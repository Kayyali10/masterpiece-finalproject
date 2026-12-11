<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Donation;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Services\Payments\StripeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Stripe\Checkout\Session;
use Stripe\Refund;
use Tests\TestCase;

class DonationCurrencyTest extends TestCase
{
    private StripeService $stripe;
    private User $owner;
    private array $payload;
    private array $session;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'services.stripe.store_rate' => '1.41',
            'services.stripe.webhook_secret' => 'whsec_fixture']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (preg_match('/create_(users|admins|notifications|payments|orders|donations|payment_attempts|stripe_webhook_events)_table|add_admin_id_to_notifications|make_user_id_nullable_in_notifications|add_refund_fields/', basename($file))) {
                (require $file)->up();
            }
        }
        $this->owner = User::factory()->create();
        Sanctum::actingAs($this->owner);
        $this->payload = ['amount' => '10.00', 'currency' => 'JOD', 'request_id' => (string) Str::uuid()];
        $this->stripe = $this->partialMock(StripeService::class);
        $this->stripe->shouldReceive('ensureAvailable')->andReturnNull();
        $this->stripe->shouldReceive('createCheckoutSession')->andReturnUsing(function ($attempt) {
            $metadata = ['payment_type' => 'donation', 'payment_attempt_id' => (string) $attempt->id,
                'donation_id' => (string) $attempt->donation_id];
            if ($attempt->donation->currency === 'JOD') {
                $metadata += ['donation_amount' => $attempt->donation->amount, 'donation_currency' => 'JOD'];
            }
            $this->session = ['id' => 'cs_test_example', 'object' => 'checkout.session', 'metadata' => $metadata,
                'mode' => 'payment', 'livemode' => false, 'client_reference_id' => (string) $attempt->id,
                'amount_total' => $attempt->amount_minor, 'currency' => 'usd', 'status' => 'open',
                'payment_status' => 'unpaid', 'payment_intent' => null, 'url' => 'https://checkout.stripe.com/example'];
            return Session::constructFrom($this->session);
        });
        $this->stripe->shouldReceive('retrieveCheckoutSession')->andReturnUsing(fn () => Session::constructFrom($this->session));
    }

    private function checkout()
    {
        return $this->postJson('/api/user/donations/checkout', $this->payload);
    }

    private function webhook(string $type, array $object, string $id = 'evt_example')
    {
        $body = json_encode(['id' => $id, 'object' => 'event', 'type' => $type, 'livemode' => false, 'data' => ['object' => $object]]);
        $stamp = time();
        $sig = hash_hmac('sha256', $stamp.'.'.$body, 'whsec_fixture');
        return $this->call('POST', '/api/webhooks/stripe', [], [], [], ['CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t=$stamp,v1=$sig"], $body);
    }

    private function complete(): void
    {
        $this->session['status'] = 'complete';
        $this->session['payment_status'] = 'paid';
        $this->session['payment_intent'] = ['id' => 'pi_fixture', 'object' => 'payment_intent', 'livemode' => false,
            'status' => 'succeeded', 'amount_received' => $this->session['amount_total'], 'currency' => 'usd',
            'metadata' => $this->session['metadata']];
    }

    public function test_quote_retry_confirmation_history_and_separate_currency_totals(): void
    {
        $this->checkout()->assertOk()->assertJsonPath('data.amount', '10.00')->assertJsonPath('data.currency', 'JOD')
            ->assertJsonPath('data.charge_amount', '14.10')->assertJsonPath('data.charge_currency', 'USD');
        config(['services.stripe.store_rate' => 'unavailable']);
        $this->checkout()->assertOk()->assertJsonPath('data.charge_amount', '14.10');
        $this->payload['amount'] = '11';
        $this->checkout()->assertUnprocessable();
        $this->assertDatabaseCount('donations', 1);
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->assertDatabaseHas('payment_attempts', ['amount_minor' => 1410, 'currency' => 'usd']);
        $this->complete();
        $this->postJson('/api/user/donations/confirm', ['donation_id' => 1])->assertOk()->assertJsonPath('data.amount', '10.00');
        $this->session['payment_intent'] = 'pi_fixture';
        $this->webhook('checkout.session.completed', $this->session)->assertOk();
        $this->webhook('checkout.session.completed', $this->session)->assertOk();
        $this->webhook('checkout.session.expired', array_merge($this->session, ['status' => 'expired',
            'payment_status' => 'unpaid', 'payment_intent' => null]), 'evt_late')->assertOk();
        $this->assertDatabaseCount('notifications', 1);
        Donation::create(['user_id' => $this->owner->id, 'amount' => '7.00', 'currency' => 'USD',
            'payment_status' => 'paid', 'payment_method' => 'stripe']);
        $this->getJson('/api/user/donations?currency=JOD')->assertOk()->assertJsonPath('data.data.0.amount', '10.00')
            ->assertJsonPath('data.total', 1);
        $this->getJson('/api/user/donations?currency=USD')->assertJsonPath('data.data.0.amount', '7.00');
        $totals = $this->getJson('/api/user/donations/statistics')->assertOk()->json('data.donated_amounts');
        $this->assertEquals(['JOD' => 10, 'USD' => 7], array_column($totals, 'total_amount', 'currency'));
        Sanctum::actingAs(Admin::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'fixture']));
        $admin = $this->getJson('/api/admin/donations/statistics')->assertOk()->json('data.received_amounts');
        $this->assertEquals(['JOD' => 10, 'USD' => 7], array_column($admin, 'total_amount', 'currency'));
    }

    public function test_invalid_amounts_signatures_and_mismatched_signed_sessions(): void
    {
        foreach (['0', '-10', '1.001', '1e2', '1000.01', ''] as $amount) {
            $this->payload['amount'] = $amount;
            $this->checkout()->assertUnprocessable();
        }
        $this->payload['amount'] = '10.00';
        $this->payload['currency'] = 'USD';
        $this->checkout()->assertUnprocessable();
        $this->assertDatabaseCount('donations', 0);
        $this->payload['currency'] = 'JOD';
        $this->checkout()->assertOk();
        $this->complete();
        $this->postJson('/api/webhooks/stripe', [])->assertBadRequest();
        foreach ([['amount_total' => 1000], ['currency' => 'jod'],
            ['metadata' => array_merge($this->session['metadata'], ['donation_amount' => '11.00'])],
            ['client_reference_id' => '99']] as $override) {
            $this->webhook('checkout.session.completed', array_merge($this->session, $override))->assertServerError();
        }
        $this->assertDatabaseHas('donations', ['payment_status' => 'pending']);
        $this->assertDatabaseCount('stripe_webhook_events', 0);
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/user/donations/confirm', ['donation_id' => 1])->assertNotFound();
    }

    public function test_legacy_usd_session_can_resume_and_expire_without_conversion(): void
    {
        $donation = Donation::create(['user_id' => $this->owner->id, 'amount' => '10.00', 'currency' => 'USD',
            'payment_status' => 'pending', 'payment_method' => 'stripe']);
        PaymentAttempt::create(['donation_id' => $donation->id, 'amount_minor' => 1000, 'currency' => 'usd',
            'status' => 'pending', 'provider' => 'stripe', 'expires_at' => now()->addHour(),
            'idempotency_key' => 'donation:'.$this->owner->id.':'.$this->payload['request_id']]);
        $this->payload['currency'] = 'USD';
        $this->checkout()->assertOk()->assertJsonPath('data.charge_amount', '10.00');
        $this->session['status'] = 'expired';
        $this->webhook('checkout.session.expired', $this->session)->assertOk();
        $this->assertDatabaseHas('donations', ['currency' => 'USD', 'payment_status' => 'cancelled']);
        $this->assertDatabaseHas('payment_attempts', ['status' => 'expired', 'amount_minor' => 1000]);
    }

    public function test_stripe_sdk_uses_persisted_usd_cents_and_original_jod_metadata(): void
    {
        $this->payload['amount'] = '10.50';
        $this->checkout()->assertOk()->assertJsonPath('data.charge_amount', '14.81');
        $attempt = PaymentAttempt::firstOrFail();
        $attempt->update(['stripe_checkout_session_id' => null]);
        config(['services.stripe.enabled' => true, 'services.stripe.currency' => 'usd', 'services.stripe.secret' => 'sk_test_fixture']);
        $http = \Mockery::mock(\Stripe\HttpClient\ClientInterface::class);
        $http->shouldReceive('request')->once()->andReturnUsing(function ($method, $url, $headers, $params) use ($attempt) {
            $this->assertSame('post', $method);
            $this->assertStringEndsWith('/checkout/sessions', $url);
            $this->assertContains('Idempotency-Key: '.$attempt->idempotency_key, $headers);
            $price = $params['line_items'][0]['price_data'];
            $this->assertEquals(1481, $price['unit_amount']);
            $this->assertSame('usd', $price['currency']);
            $this->assertSame('10.50', $params['metadata']['donation_amount']);
            $this->assertSame('JOD', $params['metadata']['donation_currency']);
            $this->assertSame($params['metadata'], $params['payment_intent_data']['metadata']);
            return [json_encode($this->session), 200, []];
        });
        \Stripe\ApiRequestor::setHttpClient($http);
        try {
            (new StripeService())->createCheckoutSession($attempt, 'Donation', 'https://example.test/thanks', 'https://example.test/back');
        } finally {
            \Stripe\ApiRequestor::setHttpClient(null);
        }
        $this->session['status'] = 'expired';
        $this->webhook('checkout.session.expired', $this->session)->assertOk();
        $this->assertDatabaseHas('payment_attempts', ['status' => 'expired', 'amount_minor' => 1481]);
    }

    public function test_historical_pending_usd_can_still_confirm_at_face_value(): void
    {
        $legacy = Donation::create(['user_id' => $this->owner->id, 'currency' => 'USD', 'amount' => '7.50',
            'payment_method' => 'stripe', 'payment_status' => 'pending']);
        $attempt = PaymentAttempt::create(['donation_id' => $legacy->id, 'amount_minor' => 750, 'currency' => 'usd',
            'provider' => 'stripe', 'status' => 'pending', 'stripe_checkout_session_id' => 'cs_test_example',
            'idempotency_key' => 'legacy', 'expires_at' => now()->addHour()]);
        $this->stripe->createCheckoutSession($attempt, 'Legacy', '', '');
        $this->complete();
        $this->postJson('/api/user/donations/confirm', ['session_id' => 'cs_test_example'])->assertOk()
            ->assertJsonPath('data.amount', '7.50')->assertJsonPath('data.currency', 'USD')->assertJsonPath('data.charge_amount', '7.50');
        $this->assertDatabaseHas('donations', ['currency' => 'USD', 'payment_status' => 'paid']);
    }

    public function test_external_refund_before_confirmation_retries_and_only_full_success_marks_refunded(): void
    {
        $this->checkout()->assertOk();
        $this->complete();
        $this->stripe->shouldReceive('managedIntentType')->with('pi_fixture')->andReturn('donation');
        $refund = ['id' => 're_one', 'object' => 'refund', 'status' => 'failed', 'currency' => 'usd',
            'payment_intent' => 'pi_fixture', 'amount' => 410];
        $this->webhook('refund.created', $refund, 'evt_early')->assertStatus(503);
        $this->webhook('checkout.session.completed', $this->session)->assertOk();
        $first = array_merge($refund, ['id' => 're_two', 'status' => 'succeeded']);
        $second = array_merge($first, ['id' => 're_three', 'amount' => 1000]);
        $this->stripe->shouldReceive('storeRefunds')->andReturn([Refund::constructFrom($refund)],
            [Refund::constructFrom($first)], [Refund::constructFrom($first), Refund::constructFrom($second)]);
        $this->webhook('refund.failed', $refund, 'evt_early')->assertOk();
        $this->webhook('refund.updated', $first, 'evt_partial')->assertOk();
        $this->assertDatabaseHas('donations', ['payment_status' => 'paid']);
        $this->assertDatabaseHas('payment_attempts', ['refund_amount_minor' => 410]);
        $this->webhook('refund.updated', $second, 'evt_full')->assertOk();
        $this->webhook('refund.updated', $second, 'evt_full')->assertOk();
        $this->webhook('checkout.session.completed', $this->session, 'evt_again')->assertOk();
        $this->assertDatabaseHas('donations', ['amount' => 10, 'currency' => 'JOD', 'payment_status' => 'refunded']);
        $this->assertDatabaseHas('payment_attempts', ['status' => 'refunded', 'refund_amount_minor' => 1410]);
    }
}
