<?php

namespace App\Http\Controllers\API\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\StripeWebhookEvent;
use App\Services\Payments\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;

class StripeWebhookController extends Controller
{
    public function handle(
        Request $request,
        StripeService $stripe
    ) {
        // Verify Stripe Signature
        try {

            $event = $stripe->constructWebhookEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature')
            );

        } catch (
            SignatureVerificationException |
            \UnexpectedValueException |
            \LogicException $exception
        ) {

            return response()->json([
                'message' => 'Invalid Stripe webhook',
            ], 400);

        }


        $object = $event->data->object;
        $storeSession = in_array($event->type, ['checkout.session.completed', 'checkout.session.expired'], true)
            && ($object->metadata->payment_type ?? null) === 'order';
        $refundEvent = in_array($event->type, ['refund.created', 'refund.updated', 'refund.failed'], true);
        if ($storeSession || $refundEvent) {
            if ($event->livemode !== false) {
                return response()->json(['message' => 'Invalid environment'], 400);
            }
            if (StripeWebhookEvent::where('stripe_event_id', $event->id)->whereNotNull('processed_at')->exists()) {
                return response()->json(['received' => true]);
            }
            $store = app(\App\Services\Payments\StorePaymentService::class);
            if ($storeSession) {
                $session = $stripe->storeSession($object->id);
                abort_unless($session->id === $object->id, 409);
                $store->reconcile($session);
            } elseif ($object->payment_intent) {
                $attempt = \App\Models\PaymentAttempt::whereNotNull('payment_id')->whereNull('donation_id')
                    ->where('stripe_payment_intent_id', $object->payment_intent)->first();
                if ($attempt) {
                    $store->syncRefund($attempt, false, $object->id);
                } elseif ($stripe->intentIsStorePayment($object->payment_intent)) {
                    return response()->json(['message' => 'Awaiting payment confirmation'], 503);
                }
            }
            StripeWebhookEvent::query()->insertOrIgnore(['stripe_event_id' => $event->id,
                'event_type' => $event->type, 'livemode' => false, 'processed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            return response()->json(['received' => true]);
        }

        // Supported Events
        if (!in_array($event->type, [
            'checkout.session.completed',
            'checkout.session.expired',
        ], true)) {

            return response()->json([
                'received' => true,
            ]);

        }


        $session = $event->data->object;


        // Currently Handle Donations Only
        if (
            ($session->metadata->payment_type ?? null)
            !== 'donation'
        ) {

            return response()->json([
                'received' => true,
            ]);

        }


        try {

            DB::transaction(function () use (
                $event,
                $session,
                $stripe
            ) {

                // Prevent Duplicate Event Processing
                StripeWebhookEvent::query()->insertOrIgnore([
                    'stripe_event_id' => $event->id,
                    'event_type' => $event->type,
                    'livemode' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $webhookEvent = StripeWebhookEvent::query()
                    ->where('stripe_event_id', $event->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($webhookEvent->processed_at !== null) {
                    return;
                }


                $stripe->reconcileDonation(
                    $session,
                    (int) ($session->metadata->payment_attempt_id ?? 0)
                );

                // Mark Event As Processed
                $webhookEvent->update([
                    'processed_at' => now(),
                ]);

            }, 3);


            return response()->json([
                'received' => true,
            ]);


        } catch (\Throwable $exception) {

            report($exception);

            return response()->json([
                'message' => 'Webhook processing failed',
            ], 500);

        }
    }
}
