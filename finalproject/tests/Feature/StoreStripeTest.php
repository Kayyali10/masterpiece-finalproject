<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Services\Payments\StripeService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Stripe\Checkout\Session;
use Stripe\Refund;
use Tests\TestCase;

class StoreStripeTest extends TestCase
{
    private $stripe;
    private User $owner;
    private array $payload;
    private string $state = 'open';

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'services.stripe.store_rate' => '1.41']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (preg_match('/create_(users|admins|notifications|product_categories|products|addresses|orders|order_items|payments|carts|cart_items|donations|payment_attempts|stripe_webhook_events)_table|update_(products|order_items|orders)_table|add_admin_id_to_notifications|make_user_id_nullable_in_notifications|add_refund_fields/', basename($file))) {
                (require $file)->up();
            }
        }
        $this->owner = User::factory()->create();
        Sanctum::actingAs($this->owner);
        DB::table('addresses')->insert(['user_id' => $this->owner->id, 'label' => 'home', 'governorate' => 'A',
            'city' => 'A', 'area' => 'A', 'street' => 'A']);
        DB::table('product_categories')->insert(['name' => 'test']);
        DB::table('products')->insert(['name' => 'test', 'category_id' => 1, 'description' => 'test', 'price' => '17.00',
            'stock_quantity' => 3, 'sku' => 'test', 'slug' => 'test']);
        DB::table('carts')->insert(['user_id' => $this->owner->id]);
        DB::table('cart_items')->insert(['cart_id' => 1, 'product_id' => 1, 'quantity' => 1]);
        $this->payload = ['address_id' => 1, 'recipient_name' => 'Tester', 'phone' => '0790000000',
            'payment_method' => 'online_payment', 'checkout_key' => (string) \Illuminate\Support\Str::uuid()];
        $this->stripe = $this->partialMock(StripeService::class);
        $this->stripe->shouldReceive('storeAvailable')->andReturnTrue();
        $this->stripe->shouldReceive('createCheckoutSession')->andReturnUsing(fn ($a) => $this->mockSession($a));
        $this->stripe->shouldReceive('storeSession')->andReturnUsing(fn () => $this->mockSession(PaymentAttempt::firstOrFail()));
    }

    private function mockSession(PaymentAttempt $attempt): Session
    {
        if ($attempt->donation_id) {
            $meta = ['payment_type' => 'donation', 'payment_attempt_id' => (string) $attempt->id, 'donation_id' => (string) $attempt->donation_id];
            return Session::constructFrom(['id' => 'cs_test_donation', 'object' => 'checkout.session', 'mode' => 'payment',
                'url' => 'https://checkout.stripe.test/donation', 'livemode' => false, 'status' => $this->state,
                'payment_status' => $this->state === 'complete' ? 'paid' : 'unpaid', 'metadata' => $meta,
                'client_reference_id' => (string) $attempt->id, 'amount_total' => $attempt->amount_minor, 'currency' => 'usd',
                'payment_intent' => $this->state === 'open' ? null : ['object' => 'payment_intent', 'id' => 'pi_donation', 'status' => 'succeeded',
                    'metadata' => $meta, 'amount_received' => $attempt->amount_minor, 'currency' => 'usd', 'livemode' => false]]);
        }
        $meta = ['order_id' => '1', 'payment_id' => '1', 'payment_attempt_id' => (string) $attempt->id, 'payment_type' => 'order'];
        return Session::constructFrom(['id' => 'cs_test_example', 'object' => 'checkout.session', 'mode' => 'payment',
            'url' => 'https://checkout.stripe.test/example', 'livemode' => false, 'status' => $this->state,
            'payment_status' => $this->state === 'complete' ? 'paid' : 'unpaid', 'client_reference_id' => (string) $attempt->id,
            'currency' => 'usd', 'amount_total' => 2820, 'metadata' => $meta,
            'payment_intent' => ['object' => 'payment_intent', 'id' => 'pi_example', 'metadata' => $meta, 'status' => 'succeeded',
                'amount_received' => 2820, 'currency' => 'usd', 'livemode' => false,
                'latest_charge' => ['object' => 'charge', 'id' => 'ch_example', 'paid' => true, 'captured' => true,
                    'amount_captured' => 2820, 'currency' => 'usd', 'livemode' => false, 'payment_intent' => 'pi_example',
                    'created' => Carbon::parse('2026-12-10 13:00:00 UTC')->timestamp]]]);
    }

    private function checkout(): void
    {
        $this->postJson('/api/user/orders', $this->payload + ['amount_minor' => 1])->assertOk()->assertJsonPath('data.charge_minor', 2820);
    }

    private function confirm()
    {
        return $this->postJson('/api/user/orders/1/confirm-payment', ['session_id' => 'cs_test_example']);
    }

    private function paid(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 13:00:00 UTC'));
        $this->checkout();
        $this->state = 'complete';
        $this->confirm()->assertOk()->assertJsonPath('data.payment.payment_status', 'paid');
    }

    public function test_checkout_retry_ownership_and_expiration(): void
    {
        $this->checkout();
        $this->checkout();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->assertDatabaseHas('products', ['stock_quantity' => 2]);
        $this->confirm()->assertOk()->assertJsonPath('data.payment.payment_status', 'pending');
        Sanctum::actingAs(User::factory()->create());
        $this->confirm()->assertNotFound();
        $this->patchJson('/api/user/orders/1/cancel', ['cancellation_reason' => 'test'])->assertNotFound();
        Sanctum::actingAs($this->owner);
        $this->state = 'expired';
        $this->confirm()->assertOk();
        $this->confirm()->assertOk();
        $this->assertDatabaseHas('products', ['stock_quantity' => 3]);
        $this->assertDatabaseHas('payment_attempts', ['status' => 'expired']);
    }

    public function test_refund_after_timeout_reconciles_after_deadline(): void
    {
        $this->paid();
        $this->travel(1439)->minutes();
        $refund = Refund::constructFrom(['id' => 're_example', 'payment_intent' => 'pi_example', 'amount' => 2820,
            'currency' => 'usd', 'status' => 'succeeded']);
        $this->stripe->shouldReceive('storeRefunds')->twice()->andReturn([], [$refund]);
        $this->stripe->shouldReceive('refundStorePayment')->once()->andThrow(new \Stripe\Exception\ApiConnectionException('Mock timeout'));
        $this->patchJson('/api/user/orders/1/cancel')->assertOk()->assertJsonPath('data.stripe_payment.refund_status', 'pending');
        $this->assertDatabaseHas('orders', ['status' => 'cancelled']);
        $this->assertDatabaseHas('payment_attempts', ['refund_status' => 'pending']);
        $this->travel(2)->minutes();
        $this->patchJson('/api/user/orders/1/cancel')->assertOk()->assertJsonPath('data.payment.payment_status', 'refunded');
        $this->patchJson('/api/user/orders/1/cancel')->assertOk();
        $this->confirm()->assertOk()->assertJsonPath('data.payment.payment_status', 'refunded');
        $this->assertDatabaseHas('products', ['stock_quantity' => 3]);
    }

    public function test_exact_deadline_and_shipped_order_are_ineligible(): void
    {
        $this->paid();
        Order::first()->update(['status' => 'shipped']);
        $this->patchJson('/api/user/orders/1/cancel')->assertUnprocessable();
        Order::first()->update(['status' => 'confirmed']);
        $this->travel(24)->hours();
        $this->patchJson('/api/user/orders/1/cancel')->assertUnprocessable();
        $this->travel(1)->seconds();
        $this->patchJson('/api/user/orders/1/cancel')->assertUnprocessable();
        $this->assertDatabaseHas('products', ['stock_quantity' => 2]);
    }

    private function webhook(string $type, array $object, string $eventId = 'evt_store')
    {
        $stamp = time();
        config(['services.stripe.webhook_secret' => 'whsec_fixture']);
        $body = json_encode(['id' => $eventId, 'object' => 'event', 'type' => $type, 'livemode' => false,
            'data' => ['object' => $object]]);
        $signature = hash_hmac('sha256', $stamp.'.'.$body, 'whsec_fixture');
        return $this->call('POST', '/api/webhooks/stripe', [], [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t=$stamp,v1=$signature"], $body);
    }

    public function test_signed_webhook_before_return_and_new_cart_contents(): void
    {
        $this->checkout();
        \App\Models\Admin::create(['name' => 'Test', 'email' => 'notify@example.test', 'password' => 'test']);
        DB::table('cart_items')->insert(['cart_id' => 1, 'product_id' => 1, 'quantity' => 1]);
        $this->state = 'complete';
        $object = $this->mockSession(PaymentAttempt::first())->toArray();
        $this->webhook('checkout.session.completed', $object)->assertOk();
        $this->confirm()->assertOk()->assertJsonPath('data.payment.payment_status', 'paid');
        $this->webhook('checkout.session.completed', $object)->assertOk();
        $this->assertDatabaseCount('stripe_webhook_events', 1);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('products', ['stock_quantity' => 2]);
        $this->assertSame(2821, $this->stripe->storeChargeMinor(2001));
        $this->assertSame(2891, $this->stripe->storeChargeMinor(2050));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('refundStates')]
    public function test_refund_statuses(string $remote, int $amount, string $expected): void
    {
        $this->paid();
        $refund = Refund::constructFrom(['object' => 'refund', 'id' => 're_example', 'payment_intent' => 'pi_example',
            'amount' => $amount, 'currency' => 'usd', 'status' => $remote]);
        $this->stripe->shouldReceive('storeRefunds')->andReturn([$refund]);
        $this->webhook('refund.updated', $refund->toArray())->assertOk();
        $this->webhook('refund.updated', $refund->toArray())->assertOk();
        $this->assertDatabaseHas('payment_attempts', ['refund_status' => $expected]);
        $this->assertDatabaseHas('payments', ['payment_status' => $expected === 'succeeded' ? 'refunded' : 'paid']);
        $this->assertDatabaseHas('products', ['stock_quantity' => $expected === 'succeeded' ? 3 : 2]);
    }

    public static function refundStates(): array
    {
        return [['failed', 2820, 'failed'], ['pending', 2820, 'pending'], ['succeeded', 2820, 'succeeded'],
            ['succeeded', 1000, 'review']];
    }

    public function test_unpaid_and_cancelled_orders_cannot_enter_fulfillment(): void
    {
        $this->checkout();
        $admin = \App\Models\Admin::create(['name' => 'Test admin', 'email' => 'admin@example.test', 'password' => 'test']);
        Sanctum::actingAs($admin);
        $this->patchJson('/api/admin/orders/1/status', ['status' => 'confirmed'])->assertUnprocessable();
        Order::first()->update(['status' => 'cancelled']);
        $this->patchJson('/api/admin/orders/1/status', ['status' => 'processing'])->assertUnprocessable();
    }

    public function test_donation_checkout_confirmation_webhook_history_and_statistics(): void
    {
        $this->stripe->shouldReceive('ensureAvailable')->andReturnNull();
        $this->stripe->shouldReceive('retrieveCheckoutSession')->andReturnUsing(fn () => $this->mockSession(PaymentAttempt::first()));
        $this->postJson('/api/user/donations/checkout', ['amount' => '5.00', 'currency' => 'USD',
            'request_id' => (string) \Illuminate\Support\Str::uuid()])->assertSuccessful();
        $this->state = 'complete';
        $this->postJson('/api/user/donations/confirm', ['session_id' => 'cs_test_donation'])->assertOk();
        $object = $this->mockSession(PaymentAttempt::first())->toArray();
        $object['payment_intent'] = 'pi_donation';
        $this->webhook('checkout.session.completed', $object)->assertOk();
        $this->getJson('/api/user/donations')->assertOk();
        $this->getJson('/api/user/donations/statistics')->assertOk();
        $this->assertDatabaseHas('donations', ['payment_status' => 'paid', 'currency' => 'USD']);
    }

    public function test_sdk_requests_use_persisted_amount_and_idempotency_keys(): void
    {
        $this->checkout();
        $attempt = PaymentAttempt::firstOrFail();
        $attempt->update(['stripe_checkout_session_id' => null, 'stripe_payment_intent_id' => 'pi_example',
            'refund_idempotency_key' => 'store-refund-1']);
        config(['services.stripe.enabled' => true, 'services.stripe.currency' => 'usd',
            'services.stripe.secret' => 'sk_test_fixture', 'services.stripe.webhook_secret' => 'whsec_fixture']);
        $client = \Mockery::mock(\Stripe\HttpClient\ClientInterface::class);
        $client->shouldReceive('request')->twice()->andReturnUsing(function ($method, $url, $headers, $params) use ($attempt) {
            $this->assertSame('post', $method);
            if (str_ends_with($url, '/refunds')) {
                $this->assertContains('Idempotency-Key: store-refund-1', $headers);
                $this->assertSame('pi_example', $params['payment_intent']);
                $this->assertEquals(2820, $params['amount']);
                return [json_encode(['object' => 'refund', 'id' => 're_fixture']), 200, []];
            }
            $this->assertStringEndsWith('/checkout/sessions', $url);
            $this->assertContains('Idempotency-Key: '.$attempt->idempotency_key, $headers);
            $this->assertSame(['card'], $params['allowed_payment_method_types']);
            $this->assertArrayNotHasKey('payment_method_types', $params);
            $this->assertEquals(2820, $params['line_items'][0]['price_data']['unit_amount']);
            $this->assertSame('1', $params['metadata']['order_id']);
            return [json_encode(['object' => 'checkout.session', 'id' => 'cs_test_fixture']), 200, []];
        });
        \Stripe\ApiRequestor::setHttpClient($client);
        try {
            $sdk = new StripeService();
            $sdk->createCheckoutSession($attempt, 'Order', 'https://example.test/success', 'https://example.test/cancel');
            $sdk->refundStorePayment($attempt);
        } finally {
            \Stripe\ApiRequestor::setHttpClient(null);
        }
    }

    public function test_abandoned_attempt_releases_only_after_remote_lookup(): void
    {
        $this->checkout();
        $attempt = PaymentAttempt::firstOrFail();
        $attempt->update(['stripe_checkout_session_id' => null, 'expires_at' => now()->subMinute()]);
        $this->stripe->shouldReceive('findStoreSession')->once()->andReturnNull();
        app(\App\Services\Payments\StorePaymentService::class)->recoverExpired($attempt);
        $this->assertDatabaseHas('products', ['stock_quantity' => 3]);
        $this->assertDatabaseHas('payment_attempts', ['status' => 'expired']);
    }

    public function test_admin_shipment_and_customer_cancellation_exclude_each_other(): void
    {
        $this->paid();
        $admin = \App\Models\Admin::create(['name' => 'Admin', 'email' => 'ship@example.test', 'password' => 'test']);
        Sanctum::actingAs($admin);
        $this->patchJson('/api/admin/orders/1/cancel', ['cancellation_reason' => 'test'])->assertUnprocessable();
        $this->patchJson('/api/admin/orders/1/status', ['status' => 'processing'])->assertOk();
        $this->patchJson('/api/admin/orders/1/status', ['status' => 'shipped'])->assertOk();
        Sanctum::actingAs($this->owner);
        $this->patchJson('/api/user/orders/1/cancel')->assertUnprocessable();
        Sanctum::actingAs($admin);
        $this->patchJson('/api/admin/orders/1/status', ['status' => 'delivered'])->assertOk();
        Sanctum::actingAs($this->owner);
        $this->patchJson('/api/user/orders/1/cancel')->assertUnprocessable();
    }

    public function test_accepted_cancellation_remains_blocked_after_failed_refund(): void
    {
        $this->paid();
        $refund = Refund::constructFrom(['object' => 'refund', 'id' => 're_example', 'payment_intent' => 'pi_example',
            'amount' => 2820, 'currency' => 'usd', 'status' => 'pending']);
        $this->stripe->shouldReceive('storeRefunds')->once()->andReturn([]);
        $this->stripe->shouldReceive('refundStorePayment')->once()->andReturn($refund);
        $this->patchJson('/api/user/orders/1/cancel')->assertOk()->assertJsonPath('data.stripe_payment.refund_status', 'pending');
        $refund->status = 'failed';
        $this->stripe->shouldReceive('storeRefunds')->once()->andReturn([$refund]);
        $this->webhook('refund.failed', $refund->toArray())->assertOk();
        $this->patchJson('/api/user/orders/1/cancel')->assertOk()->assertJsonPath('data.stripe_payment.refund_status', 'failed');
        $this->assertDatabaseHas('products', ['stock_quantity' => 3]);
        $this->assertDatabaseHas('payments', ['payment_status' => 'paid']);
        $this->assertDatabaseHas('orders', ['status' => 'cancelled']);
    }

    public function test_mismatched_charge_and_unsigned_webhook_leave_payment_pending(): void
    {
        $this->checkout();
        $this->state = 'complete';
        $session = $this->mockSession(PaymentAttempt::first());
        $session->payment_intent->amount_received = 1;
        $this->app->instance(StripeService::class, $this->mock(StripeService::class, function ($mock) use ($session) {
            $mock->shouldReceive('storeSession')->once()->andReturn($session);
        }));
        $this->confirm()->assertStatus(409);
        $this->app->instance(StripeService::class, new StripeService());
        config(['services.stripe.webhook_secret' => 'whsec_fixture']);
        $this->postJson('/api/webhooks/stripe', ['type' => 'checkout.session.completed'])->assertBadRequest();
        $this->assertDatabaseHas('payments', ['payment_status' => 'pending']);
        $this->assertDatabaseHas('products', ['stock_quantity' => 2]);
    }

    public function test_invalid_stock_and_hidden_card_method(): void
    {
        DB::table('cart_items')->update(['quantity' => 4]);
        $this->postJson('/api/user/orders', $this->payload)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['stock_quantity' => 3]);
        $this->app->instance(StripeService::class, new StripeService());
        config(['services.stripe.enabled' => false]);
        $this->withoutVite()->get('/store/checkout')->assertOk()->assertSee('value="cash_on_delivery"', false)
            ->assertDontSee('value="online_payment"', false);
        $this->postJson('/api/user/orders', $this->payload)->assertStatus(503);
    }

    public function test_cash_checkout_and_cancellation(): void
    {
        $this->payload['payment_method'] = 'cash_on_delivery';
        unset($this->payload['checkout_key']);
        $this->postJson('/api/user/orders', $this->payload)->assertCreated()->assertJsonPath('data.payment.currency', 'JOD');
        $this->patchJson('/api/user/orders/1/cancel', ['cancellation_reason' => 'test'])->assertOk();
        $this->assertDatabaseCount('payment_attempts', 0);
        $this->assertDatabaseHas('products', ['stock_quantity' => 3]);
    }
}
