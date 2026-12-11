<?php

namespace App\Services\Payments;

use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Services\NotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Stripe\Checkout\Session;

class StorePaymentService
{
    public function __construct(private StripeService $stripe) {}

    public function checkout(PaymentAttempt $attempt): array
    {
        $order = $attempt->payment->order;
        $url = rtrim(config('app.url'), '/') . route('user.store.orders.show', $order->id, false);
        if ($attempt->expires_at->isPast() && !$attempt->stripe_checkout_session_id) {
            $this->recoverExpired($attempt);
            return ['order' => $order, 'order_url' => $url, 'checkout_url' => null, 'cart_count' => 0];
        }
        $session = $this->stripe->createCheckoutSession($attempt, $order->order_number,
            $url . '?session_id={CHECKOUT_SESSION_ID}', $url . '?checkout=cancelled');
        $this->verifySession($attempt, $session);
        PaymentAttempt::whereKey($attempt->id)->whereNull('stripe_checkout_session_id')
            ->update(['stripe_checkout_session_id' => $session->id]);
        if ($session->status !== 'open') {
            $this->reconcile($this->stripe->storeSession($session->id));
        }
        return ['order' => $order, 'checkout_url' => $session->status === 'open' ? $session->url : null,
            'order_url' => $url, 'charge_minor' => $attempt->amount_minor, 'currency' => 'USD', 'cart_count' => 0];
    }

    public function recoverExpired(PaymentAttempt $attempt): void
    {
        if (!$attempt->expires_at->isPast()) {
            return;
        }
        $session = $attempt->stripe_checkout_session_id
            ? $this->stripe->storeSession($attempt->stripe_checkout_session_id)
            : $this->stripe->findStoreSession($attempt);
        if ($session) {
            $this->reconcile($session);
            return;
        }
        // No remote session exists and Stripe can no longer create one with the persisted expiry.
        DB::transaction(function () use ($attempt) {
            $order = Order::lockForUpdate()->findOrFail($attempt->payment->order_id);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            $attempt = $payment->paymentAttempts()->lockForUpdate()->findOrFail($attempt->id);
            if ($attempt->status === 'pending' && !$attempt->stripe_checkout_session_id) {
                $this->cancelAndRestock($order, 'انتهت صلاحية جلسة الدفع.');
                $attempt->update(['status' => 'expired']);
                $payment->update(['payment_status' => 'cancelled']);
            }
        }, 3);
    }

    private function verifySession(PaymentAttempt $attempt, Session $session): void
    {
        $metadata = $session->metadata;
        $payment = $attempt->payment;
        if (!$payment || $payment->payment_method !== Payment::METHOD_ONLINE_PAYMENT || $attempt->donation_id
            || $attempt->provider !== 'stripe' || $session->livemode !== false || $session->mode !== 'payment'
            || !str_starts_with($session->id, 'cs_test_') || $metadata->payment_type !== 'order'
            || $session->client_reference_id !== (string) $attempt->id
            || $metadata->payment_attempt_id !== (string) $attempt->id
            || $metadata->payment_id !== (string) $payment->id || $metadata->order_id !== (string) $payment->order_id
            || ($attempt->stripe_checkout_session_id && $attempt->stripe_checkout_session_id !== $session->id)
            || $session->amount_total !== $attempt->amount_minor || $session->currency !== 'usd'
            || $attempt->currency !== 'usd') {
            throw new \UnexpectedValueException('Store checkout verification failed.');
        }
    }

    public function reconcile(Session $session): void
    {
        $attempt = PaymentAttempt::findOrFail($session->metadata->payment_attempt_id);
        $this->verifySession($attempt, $session);
        DB::transaction(function () use ($attempt, $session) {
            $order = Order::lockForUpdate()->findOrFail($attempt->payment->order_id);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            $attempt = $payment->paymentAttempts()->lockForUpdate()->findOrFail($attempt->id);
            $this->verifySession($attempt, $session);
            if ($attempt->status !== 'pending') {
                return;
            }
            $attempt->stripe_checkout_session_id = $session->id;
            if ($session->status === 'expired' && $session->payment_status === 'unpaid') {
                $this->cancelAndRestock($order, 'انتهت صلاحية جلسة الدفع.');
                $payment->update(['payment_status' => 'cancelled']);
                $attempt->status = 'expired';
            } elseif ($session->status === 'complete' && $session->payment_status === 'paid') {
                $intent = $session->payment_intent;
                $charge = $intent->latest_charge ?? null;
                if (!$intent instanceof \Stripe\PaymentIntent || !$charge instanceof \Stripe\Charge
                    || !str_starts_with($intent->id, 'pi_') || ($attempt->stripe_payment_intent_id && $attempt->stripe_payment_intent_id !== $intent->id)
                    || ($payment->transaction_reference && $payment->transaction_reference !== $intent->id)
                    || $intent->livemode !== false || $intent->status !== 'succeeded' || $intent->currency !== 'usd'
                    || $intent->amount_received !== $attempt->amount_minor || $intent->metadata->payment_attempt_id !== (string) $attempt->id
                    || $intent->metadata->order_id !== (string) $order->id || $intent->metadata->payment_id !== (string) $payment->id
                    || $intent->metadata->payment_type !== 'order' || !$charge || !$charge->paid || !$charge->captured
                    || $charge->payment_intent !== $intent->id || $charge->amount_captured !== $attempt->amount_minor
                    || !$charge->created || $charge->currency !== 'usd' || $charge->livemode !== false) {
                    throw new \UnexpectedValueException('Store charge verification failed.');
                }
                $paidAt = Carbon::createFromTimestampUTC($charge->created);
                $attempt->fill(['stripe_payment_intent_id' => $intent->id, 'status' => 'paid', 'paid_at' => $paidAt]);
                $payment->update(['payment_status' => 'paid', 'paid_at' => $paidAt, 'transaction_reference' => $intent->id]);
                $order->update(['status' => 'confirmed']);
                NotificationService::order($order, 'تم تأكيد الدفع والطلب');
                NotificationService::sendToAllAdmins('New Order',
                    "A new order {$order->order_number} has been placed.", Notification::TYPE_SYSTEM);
            }
            $attempt->save();
        }, 3);
        // A refund webhook may have arrived before the intent was linked locally.
        if (($session->payment_intent->latest_charge->amount_refunded ?? 0) > 0) {
            $this->syncRefund($attempt->refresh());
        }
    }

    private function cancelAndRestock(Order $order, string $reason): void
    {
        if ($order->status === 'cancelled') {
            return;
        }
        foreach ($order->orderItems()->orderBy('product_id')->get() as $item) {
            Product::lockForUpdate()->findOrFail($item->product_id)->increment('stock_quantity', $item->quantity);
        }
        $order->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancellation_reason' => $reason]);
    }

    public function cancel(int $userId, int $orderId): PaymentAttempt
    {
        $attempt = DB::transaction(function () use ($userId, $orderId) {
            $order = Order::where('user_id', $userId)->lockForUpdate()->findOrFail($orderId);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            $attempt = $payment->paymentAttempts()->where('provider', 'stripe')->whereNull('donation_id')->lockForUpdate()->firstOrFail();
            if ($attempt->refund_requested_at) {
                return $attempt;
            }
            if ($payment->payment_method !== 'online_payment' || $payment->payment_status !== 'paid'
                || $attempt->status !== 'paid' || !$attempt->stripe_payment_intent_id || !$attempt->paid_at
                || $attempt->refund_status || !in_array($order->status, ['confirmed', 'processing'], true)) {
                throw ValidationException::withMessages(['order' => 'لا يمكن إلغاء هذا الطلب.']);
            }
            if (now()->gte($attempt->paid_at->copy()->addHours(24))) {
                throw ValidationException::withMessages(['order' => 'انتهت المدة المسموح بها لإلغاء الطلب.']);
            }
            $attempt->update(['refund_requested_at' => now(), 'refund_idempotency_key' => 'store-refund-'.$attempt->id,
                'refund_status' => 'pending', 'refund_amount_minor' => $attempt->amount_minor, 'refund_currency' => $attempt->currency]);
            $this->cancelAndRestock($order, 'إلغاء الطلب واسترداد المبلغ');
            NotificationService::order($order, 'تم إلغاء الطلب وجارٍ استرداد المبلغ');
            NotificationService::sendToAllAdmins('Order Cancelled',
                "Order {$order->order_number} has been cancelled by the customer.", Notification::TYPE_SYSTEM);
            return $attempt;
        }, 3);
        if ($attempt->refund_status === 'pending') {
            try {
                $this->syncRefund($attempt, true);
            } catch (\Stripe\Exception\ApiErrorException $error) {
                // Stripe may already have accepted the request. Leave reconciliation to the same operation.
                report($error);
            }
        }
        return $attempt->refresh();
    }

    public function syncRefund(PaymentAttempt $attempt, bool $submit = false, ?string $eventRefundId = null, bool $expectRefund = false): void
    {
        $refunds = [];
        foreach ($this->stripe->storeRefunds($attempt) as $existing) {
            $refunds[] = $existing;
        }
        if ($eventRefundId && !in_array($eventRefundId, array_map(fn ($r) => $r->id, $refunds), true)) {
            throw new \UnexpectedValueException('Webhook refund unavailable for this intent.');
        }
        if (!$refunds && $submit) {
            try {
                $refunds[] = $this->stripe->refundStorePayment($attempt);
            } catch (\Stripe\Exception\InvalidRequestException $error) {
                // An external refund can win the race between listing and creation.
                foreach ($this->stripe->storeRefunds($attempt) as $existing) {
                    $refunds[] = $existing;
                }
                if (!$refunds) {
                    DB::transaction(function () use ($attempt) {
                        $changed = PaymentAttempt::whereKey($attempt->id)->where('refund_status', 'pending')
                            ->whereNull('stripe_refund_id')->update(['refund_status' => 'failed']);
                        if ($changed) NotificationService::order($attempt->payment->order, 'تعذر استرداد المبلغ');
                    });
                    report($error);
                    return;
                }
            }
        }
        if (!$refunds) {
            if ($expectRefund) throw new \UnexpectedValueException('Awaiting Stripe refund records.');
            return;
        }
        $seen = [];
        $succeeded = 0;
        $pending = 0;
        foreach ($refunds as $entry) {
            if (!$entry->id || isset($seen[$entry->id]) || $entry->payment_intent !== $attempt->stripe_payment_intent_id
                || $entry->currency !== $attempt->currency || !is_int($entry->amount)
                || $entry->amount < 1 || $entry->amount > $attempt->amount_minor) {
                throw new \UnexpectedValueException('Refund details mismatch.');
            }
            $seen[$entry->id] = true;
            if ($entry->status === 'succeeded') $succeeded += $entry->amount;
            elseif (!in_array($entry->status, ['failed', 'canceled'], true)) $pending += $entry->amount;
        }
        if ($succeeded + $pending > $attempt->amount_minor) {
            throw new \UnexpectedValueException('Refunds exceed the captured amount.');
        }
        $status = match (true) {
            $succeeded === $attempt->amount_minor => 'succeeded',
            $succeeded > 0 => 'review',
            $pending === $attempt->amount_minor => 'pending',
            $pending > 0 => 'review',
            default => 'failed',
        };
        $amount = $succeeded ?: ($pending ?: $refunds[0]->amount);
        DB::transaction(function () use ($attempt, $refunds, $seen, $amount, $status) {
            $order = Order::lockForUpdate()->findOrFail($attempt->payment->order_id);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            $attempt = $payment->paymentAttempts()->lockForUpdate()->findOrFail($attempt->id);
            if ($attempt->stripe_refund_id && !isset($seen[$attempt->stripe_refund_id])) {
                throw new \UnexpectedValueException('Stored refund missing from Stripe response.');
            }
            if ($attempt->refund_status === 'succeeded' || ($status === 'pending' && in_array($attempt->refund_status, ['failed', 'review'], true))) {
                return;
            }
            if ($attempt->refund_status !== $status && $status !== 'review') {
                NotificationService::order($order, match ($status) {
                    'succeeded' => 'تم استرداد المبلغ',
                    'failed' => 'تعذر استرداد المبلغ',
                    'pending' => 'جارٍ استرداد المبلغ',
                });
            }
            $attempt->fill(['stripe_refund_id' => $attempt->stripe_refund_id ?? $refunds[0]->id, 'refund_status' => $status,
                'refund_amount_minor' => $amount, 'refund_currency' => $attempt->currency]);
            if ($status === 'succeeded') {
                $attempt->status = 'refunded';
                $attempt->refunded_at ??= now();
                $payment->update(['payment_status' => 'refunded']);
                if (in_array($order->status, ['confirmed', 'processing'], true)) {
                    $this->cancelAndRestock($order, 'استرداد كامل المبلغ');
                }
            }
            $attempt->save();
        }, 3);
    }
}
