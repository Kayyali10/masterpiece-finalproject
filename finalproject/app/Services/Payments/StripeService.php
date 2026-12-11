<?php

namespace App\Services\Payments;

use App\Models\Donation;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeService
{
    private ?StripeClient $client = null;


    /*
    |--------------------------------------------------------------------------
    | Stripe Configuration
    |--------------------------------------------------------------------------
    */

    public function isEnabled(): bool
    {
        return (bool) config(
            'services.stripe.enabled',
            false
        );
    }


    public function getCurrency(): string
    {
        return strtolower(
            (string) config(
                'services.stripe.currency',
                'usd'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Stripe Client
    |--------------------------------------------------------------------------
    */

    private function getClient(): StripeClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $secret = (string) config(
            'services.stripe.secret'
        );

        if ($secret === '') {
            throw new RuntimeException(
                'Stripe secret key is not configured.'
            );
        }

        // Only allow test keys during development.
        if (!str_starts_with($secret, 'sk_test_')) {
            throw new RuntimeException(
                'Only Stripe test keys are allowed.'
            );
        }

        $this->client = new StripeClient($secret);

        return $this->client;
    }


    /*
    |--------------------------------------------------------------------------
    | Payment Availability
    |--------------------------------------------------------------------------
    */

    public function ensureAvailable(): void
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException(
                'Online payments are currently disabled.'
            );
        }

        if ($this->getCurrency() !== 'usd') {
            throw new LogicException(
                'Only USD is currently supported.'
            );
        }

        $webhookSecret = (string) config(
            'services.stripe.webhook_secret'
        );

        if (!str_starts_with($webhookSecret, 'whsec_')) {
            throw new RuntimeException(
                'Stripe webhook secret is not configured.'
            );
        }

        $this->getClient();
    }


    /*
    |--------------------------------------------------------------------------
    | Convert USD to Minor Units
    |--------------------------------------------------------------------------
    */

    public function toMinorUnits(
        string $amount,
        string $currency = 'usd'
    ): int {
        $currency = strtolower($currency);

        if ($currency !== 'usd') {
            throw new InvalidArgumentException(
                'Unsupported payment currency.'
            );
        }

        $amount = trim($amount);

        if (
            !preg_match(
                '/\A[0-9]{1,6}(?:\.[0-9]{1,2})?\z/',
                $amount
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid payment amount.'
            );
        }

        $parts = explode('.', $amount, 2);

        $whole = (int) $parts[0];

        $fraction = str_pad(
            $parts[1] ?? '',
            2,
            '0'
        );

        $minorAmount =
            ($whole * 100) + (int) $fraction;

        if ($minorAmount <= 0) {
            throw new InvalidArgumentException(
                'Payment amount must be greater than zero.'
            );
        }

        return $minorAmount;
    }


    /*
    |--------------------------------------------------------------------------
    | Convert Minor Units to USD
    |--------------------------------------------------------------------------
    */

    public function fromMinorUnits(
        int $amount,
        string $currency = 'usd'
    ): string {
        if (strtolower($currency) !== 'usd') {
            throw new InvalidArgumentException(
                'Unsupported payment currency.'
            );
        }

        if ($amount < 0) {
            throw new InvalidArgumentException(
                'Invalid payment amount.'
            );
        }

        return sprintf(
            '%d.%02d',
            intdiv($amount, 100),
            $amount % 100
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Create Checkout Session
    |--------------------------------------------------------------------------
    */

    public function createCheckoutSession(
        PaymentAttempt $attempt,
        string $description,
        string $successUrl,
        string $cancelUrl
    ): Session {
        $this->ensureAvailable();

        if (!$attempt->exists) {
            throw new LogicException(
                'Payment attempt must be saved first.'
            );
        }

        if (
            $attempt->provider !==
            PaymentAttempt::PROVIDER_STRIPE
        ) {
            throw new LogicException(
                'Invalid payment provider.'
            );
        }

        if (
            $attempt->status !==
            PaymentAttempt::STATUS_PENDING
        ) {
            throw new LogicException(
                'Payment attempt is not pending.'
            );
        }

        $currency = strtolower($attempt->currency);

        if ($currency !== $this->getCurrency()) {
            throw new LogicException(
                'Payment currency mismatch.'
            );
        }

        if ($attempt->amount_minor < 50) {
            throw new InvalidArgumentException(
                'Payment amount is below the minimum.'
            );
        }


        /*
         * A payment attempt must belong to either
         * an order payment or a donation.
         */

        $hasPayment = $attempt->payment_id !== null;

        $hasDonation = $attempt->donation_id !== null;

        if ($hasPayment === $hasDonation) {
            throw new LogicException(
                'Invalid payment attempt ownership.'
            );
        }


        /*
         * Reuse an existing Checkout Session.
         */

        if ($attempt->stripe_checkout_session_id) {
            return $this->retrieveCheckoutSession(
                $attempt->stripe_checkout_session_id
            );
        }

        if (empty($attempt->idempotency_key)) {
            throw new LogicException(
                'Missing payment idempotency key.'
            );
        }


        /*
         * Internal payment metadata.
         */

        $metadata = [
            'payment_attempt_id' => (string) $attempt->id,

            'payment_type' => $hasDonation
                ? 'donation'
                : 'order',
        ];

        if ($hasDonation) {
            $metadata['donation_id'] =
                (string) $attempt->donation_id;
        }

        $jodDonation = $hasDonation && $attempt->donation->currency === 'JOD';
        if ($jodDonation) {
            $metadata['donation_currency'] = 'JOD';
            $metadata['donation_amount'] = $attempt->donation->amount;
        }

        if ($hasPayment) {
            $metadata['order_id'] = (string) $attempt->payment->order_id;
            $metadata['payment_id'] =
                (string) $attempt->payment_id;
        }


        /*
         * Stable expiration time for safe retries.
         */

        if (!$attempt->expires_at) {
            throw new LogicException(
                'Payment expiration time is required.'
            );
        }

        $expiresAt = $attempt->expires_at->timestamp;


        /*
         * Create Stripe Hosted Checkout Session.
         */

        return $this->getClient()
            ->checkout
            ->sessions
            ->create([

                'mode' => 'payment',
                ...(($hasPayment || $jodDonation) ? ['adaptive_pricing' => ['enabled' => false]] : []),

                'allowed_payment_method_types' => [
                    'card',
                ],  

                'client_reference_id' =>
                    (string) $attempt->id,

                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => $currency,

                            'product_data' => [
                                'name' => $description,
                            ],

                            'unit_amount' =>
                                $attempt->amount_minor,
                        ],

                        'quantity' => 1,
                    ],
                ],

                'metadata' => $metadata,

                'payment_intent_data' => [
                    ...($hasPayment ? ['capture_method' => 'automatic'] : []),
                    'metadata' => $metadata,
                ],

                'success_url' => $successUrl,

                'cancel_url' => $cancelUrl,

                'expires_at' => $expiresAt,

            ], [

                'idempotency_key' =>
                    $attempt->idempotency_key,

            ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Retrieve Checkout Session
    |--------------------------------------------------------------------------
    */

    public function retrieveCheckoutSession(
        string $sessionId,
        bool $expandIntent = false
    ): Session {
        if (!str_starts_with($sessionId, 'cs_test_')) {
            throw new InvalidArgumentException(
                'Invalid Stripe test session ID.'
            );
        }

        return $this->getClient()
            ->checkout
            ->sessions
            ->retrieve($sessionId, $expandIntent ? ['expand' => ['payment_intent']] : []);
    }


    /*
    |--------------------------------------------------------------------------
    | Expire Checkout Session
    |--------------------------------------------------------------------------
    */

    public function storeAvailable(): bool
    {
        try {
            $this->ensureAvailable();
            return config('services.stripe.store_rate') === '1.41'
                && \Illuminate\Support\Facades\Schema::hasColumn('payment_attempts', 'refund_status');
        } catch (\RuntimeException | \LogicException) {
            return false;
        }
    }

    public function storeChargeMinor(int $jodHundredths): int
    {
        $rate = (string) config('services.stripe.store_rate');
        if ($rate !== '1.41' || $jodHundredths < 1 || $jodHundredths > 9999999999) {
            throw new LogicException('Invalid sandbox store rate or amount.');
        }
        return intdiv($jodHundredths * (int) str_replace('.', '', $rate) + 50, 100);
    }

    public function storeSession(string $id): Session
    {
        if (!str_starts_with($id, 'cs_test_')) {
            throw new LogicException('Expected a test checkout session.');
        }
        return $this->getClient()->checkout->sessions->retrieve($id, ['expand' => ['payment_intent.latest_charge']]);
    }

    public function findStoreSession(PaymentAttempt $attempt): ?Session
    {
        $sessions = $this->getClient()->checkout->sessions->all(['created' => [
            'gte' => $attempt->created_at->copy()->subMinutes(5)->timestamp,
            'lte' => $attempt->expires_at->timestamp,
        ]]);
        foreach ($sessions->autoPagingIterator() as $session) {
            if (($session->metadata->payment_type ?? null) === 'order'
                && $session->client_reference_id === (string) $attempt->id
                && ($session->metadata->payment_id ?? null) === (string) $attempt->payment_id) {
                return $this->storeSession($session->id);
            }
        }
        return null;
    }

    public function managedIntentType(string $id): ?string
    {
        $intent = $this->getClient()->paymentIntents->retrieve($id);
        return $intent->id === $id && $intent->livemode === false ? ($intent->metadata->payment_type ?? null) : null;
    }

    public function storeRefunds(PaymentAttempt $attempt): iterable
    {
        return $this->getClient()->refunds->all(['payment_intent' => $attempt->stripe_payment_intent_id])->autoPagingIterator();
    }

    public function refundStorePayment(PaymentAttempt $attempt): \Stripe\Refund
    {
        return $this->getClient()->refunds->create([
            'payment_intent' => $attempt->stripe_payment_intent_id,
            'amount' => $attempt->amount_minor,
            'metadata' => ['payment_attempt_id' => (string) $attempt->id],
        ], ['idempotency_key' => $attempt->refund_idempotency_key]);
    }

    // Mirror externally issued Stripe refunds. This path never requests a refund.
    public function syncDonationRefund(PaymentAttempt $attempt, ?string $refundId): void
    {
        $total = 0;
        $seen = [];
        foreach ($this->storeRefunds($attempt) as $refund) {
            if (!$refund->id || isset($seen[$refund->id]) || $refund->payment_intent !== $attempt->stripe_payment_intent_id
                || $refund->currency !== 'usd' || !is_int($refund->amount) || $refund->amount <= 0) {
                throw new LogicException('Donation refund details mismatch.');
            }
            $seen[$refund->id] = true;
            if ($refund->status === 'succeeded') $total += $refund->amount;
        }
        if (!$seen || ($refundId !== null && !isset($seen[$refundId])) || $total > $attempt->amount_minor) {
            throw new LogicException('Donation refund cannot be verified.');
        }
        DB::transaction(function () use ($attempt, $total) {
            $locked = PaymentAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            $donation = Donation::query()->lockForUpdate()->findOrFail($locked->donation_id);
            if ($locked->provider !== 'stripe' || $locked->payment_id !== null || $locked->currency !== 'usd'
                || $locked->stripe_payment_intent_id !== $attempt->stripe_payment_intent_id
                || $locked->amount_minor !== $attempt->amount_minor || $donation->payment_method !== Donation::METHOD_STRIPE
                || $donation->transaction_reference !== $locked->stripe_payment_intent_id
                || !in_array($locked->status, ['paid', 'refunded'], true)) {
                throw new LogicException('Awaiting verified donation payment.');
            }
            if ($total <= (int) $locked->refund_amount_minor || $locked->status === 'refunded') return;
            $full = $total === $locked->amount_minor;
            $locked->refund_amount_minor = $total;
            $locked->refund_currency = 'usd';
            $locked->refund_status = $full ? 'succeeded' : 'review';
            if ($full) {
                $locked->status = PaymentAttempt::STATUS_REFUNDED;
                $locked->refunded_at = now();
                $donation->update(['payment_status' => Donation::STATUS_REFUNDED]);
            }
            $locked->saveOrFail();
        }, 3);
    }

    public function expireCheckoutSession(
        string $sessionId
    ): Session {
        $session = $this->retrieveCheckoutSession(
            $sessionId
        );

        if ($session->status !== 'open') {
            return $session;
        }

        return $this->getClient()
            ->checkout
            ->sessions
            ->expire($sessionId, []);
    }


    /*
    |--------------------------------------------------------------------------
    | Verify Stripe Webhook Signature
    |--------------------------------------------------------------------------
    */

    public function constructWebhookEvent(
        string $payload,
        string $signature
    ): Event {
        $secret = (string) config(
            'services.stripe.webhook_secret'
        );

        if ($secret === '') {
            throw new RuntimeException(
                'Stripe webhook secret is not configured.'
            );
        }

        $event = Webhook::constructEvent(
            $payload,
            $signature,
            $secret
        );

        if ($event->livemode !== false) {
            throw new LogicException(
                'Live Stripe events are not allowed.'
            );
        }

        return $event;
    }


    /*
    |--------------------------------------------------------------------------
    | Validate Completed Payment
    |--------------------------------------------------------------------------
    */

    public function matchesDonationMetadata($metadata, PaymentAttempt $attempt, Donation $donation): bool
    {
        if (($metadata->payment_type ?? null) !== 'donation'
            || ($metadata->payment_attempt_id ?? null) !== (string) $attempt->id
            || ($metadata->donation_id ?? null) !== (string) $donation->id) {
            return false;
        }
        // Legacy USD sessions predate original-amount metadata and charged at face value.
        if ($donation->currency === 'USD') {
            return !isset($metadata->donation_currency) && !isset($metadata->donation_amount)
                && $this->toMinorUnits($donation->amount) === $attempt->amount_minor;
        }
        return $donation->currency === 'JOD' && ($metadata->donation_currency ?? null) === 'JOD'
            && ($metadata->donation_amount ?? null) === $donation->amount;
    }

    public function reconcileDonation(Session $session, int $attemptId, ?int $ownerId = null): Donation
    {
        return DB::transaction(function () use ($session, $attemptId, $ownerId) {
            $attempt = PaymentAttempt::query()->lockForUpdate()->findOrFail($attemptId);
            $donation = Donation::query()
                ->when($ownerId !== null, fn ($query) => $query->where('user_id', $ownerId))
                ->lockForUpdate()->findOrFail($attempt->donation_id);

            if ($session->livemode !== false || $session->mode !== 'payment'
                || !str_starts_with((string) $session->id, 'cs_test_')
                || $attempt->provider !== PaymentAttempt::PROVIDER_STRIPE || $attempt->payment_id !== null
                || $donation->payment_method !== Donation::METHOD_STRIPE
                || !$this->matchesDonationMetadata($session->metadata, $attempt, $donation)
                || $session->client_reference_id !== (string) $attemptId
                || ($attempt->stripe_checkout_session_id !== null && $attempt->stripe_checkout_session_id !== $session->id)
                || $session->currency !== 'usd' || strtolower($attempt->currency) !== 'usd'
                || $session->amount_total !== $attempt->amount_minor) {
                throw new LogicException('Donation checkout information mismatch.');
            }

            $paid = $this->isSessionPaid($session);
            $intent = $session->payment_intent;
            if ($paid && ($ownerId !== null || $intent instanceof \Stripe\PaymentIntent)) {
                if (!$intent instanceof \Stripe\PaymentIntent || $intent->livemode !== false
                    || $intent->status !== 'succeeded' || $intent->currency !== 'usd'
                    || $intent->amount_received !== $attempt->amount_minor
                    || !$this->matchesDonationMetadata($intent->metadata, $attempt, $donation)) {
                    throw new LogicException('Unverified donation payment intent.');
                }
                $intent = $intent->id;
            }
            if ($paid && (!is_string($intent) || !preg_match('/^pi_[A-Za-z0-9]+$/D', $intent)
                || ($attempt->stripe_payment_intent_id !== null && $attempt->stripe_payment_intent_id !== $intent)
                || ($donation->transaction_reference !== null && $donation->transaction_reference !== $intent))) {
                throw new LogicException('Donation payment intent mismatch.');
            }

            if ($attempt->status !== PaymentAttempt::STATUS_PENDING || $donation->payment_status !== Donation::STATUS_PENDING) {
                // A duplicate completion or stale expiration must preserve the recorded outcome.
                if ($paid && $donation->payment_status !== Donation::STATUS_REFUNDED
                    && ($donation->payment_status !== Donation::STATUS_PAID || $attempt->status !== PaymentAttempt::STATUS_PAID
                        || $attempt->stripe_payment_intent_id !== $intent || $donation->transaction_reference !== $intent)) {
                    throw new LogicException('Inconsistent confirmed donation.');
                }
                return $donation;
            }

            $attempt->stripe_checkout_session_id = $session->id;
            if ($paid) {
                $attempt->status = PaymentAttempt::STATUS_PAID;
                $attempt->stripe_payment_intent_id = $intent;
                $attempt->paid_at = now();
                $donation->payment_status = Donation::STATUS_PAID;
                $donation->transaction_reference = $intent;
            } elseif ($session->status === 'expired' && $session->payment_status === 'unpaid') {
                $attempt->status = PaymentAttempt::STATUS_EXPIRED;
                $donation->payment_status = Donation::STATUS_CANCELLED;
            }
            if ($attempt->isDirty()) $attempt->saveOrFail();
            if ($donation->isDirty()) $donation->saveOrFail();
            if ($paid) {
                NotificationService::sendToUser($donation->user_id, 'تم التبرع بنجاح',
                    'شكرًا لمساهمتك في دعم مبادرة WildGuard.', Notification::TYPE_DONATION);
            }

            return $donation;
        }, 3);
    }

    public function isSessionPaid(
        Session $session
    ): bool {
        return $session->livemode === false
            && $session->status === 'complete'
            && $session->payment_status === 'paid';
    }
}
