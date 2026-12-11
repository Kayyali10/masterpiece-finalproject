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
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->owner->id, 'type' => 'order']);
        $this->assertDatabaseHas('notifications', ['admin_id' => 1, 'user_id' => null]);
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
    public function test_cart_quantity_prices_availability_and_ownership(): void
    {
        $cart = '/api/user/cart';
        $this->patchJson("$cart/items/1", ['quantity' => 0])->assertUnprocessable();
        $this->patchJson("$cart/items/1", ['quantity' => 4])->assertUnprocessable();
        $this->postJson("$cart/items", ['quantity' => 1, 'product_id' => 1, 'price' => 0])->assertOk()
            ->assertJsonPath('data.total_quantity', 2)->assertJsonPath('data.total_items', 1);
        DB::table('products')->update(['sale_price' => '9.99']);
        $this->getJson($cart)->assertJsonPath('data.subtotal', '19.98')->assertJsonPath('data.checkout_total', '22.98');
        foreach (['products','product_categories'] as $table) {
            DB::table($table)->update(['is_active' => false]);
            $this->getJson($cart)->assertJsonPath('data.can_checkout', false);
            $this->postJson('/api/user/orders', $this->payload)->assertUnprocessable();
            DB::table($table)->update(['is_active' => true]);
        }
        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson("$cart/items/1")->assertNotFound();
        $this->postJson('/api/user/orders', $this->payload)->assertNotFound();
        Sanctum::actingAs($this->owner);
        $this->deleteJson("$cart/items/1")->assertOk()->assertJsonPath('data.total_quantity', 0);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_keyed_cash_replay_preserves_new_cart_and_historical_receipt(): void
    {
        $this->payload['payment_method'] = 'cash_on_delivery';
        $this->payload['total_amount'] = '0.01';
        $this->postJson('/api/user/orders', $this->payload)->assertCreated()->assertJsonPath('data.payment.amount', '20.00');
        DB::table('products')->update(['name' => 'Renamed', 'price' => '25.00']);
        $this->postJson('/api/user/cart/items', ['product_id' => 1, 'quantity' => 1])->assertOk();
        $this->postJson('/api/user/orders', $this->payload)->assertOk()->assertJsonPath('data.cart_count', 1)
            ->assertJsonPath('data.order_items.0.unit_price', '17.00')->assertJsonPath('data.order_items.0.product_name', 'test');
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('products', ['stock_quantity' => 2]);
        Sanctum::actingAs(\App\Models\Admin::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'test']));
        $this->deleteJson('/api/admin/products/1')->assertStatus(409);
        $this->patchJson('/api/admin/payments/1/confirm')->assertUnprocessable();
        foreach (['confirmed','processing','shipped'] as $status) {
            $this->patchJson('/api/admin/orders/1/status', compact('status'))->assertOk();
        }
        $this->patchJson('/api/admin/orders/1/status', ['status' => 'delivered'])->assertUnprocessable();
        $this->patchJson('/api/admin/payments/1/confirm')->assertOk();
        $this->patchJson('/api/admin/orders/1/status', ['status' => 'delivered'])->assertOk();
        $this->assertDatabaseHas('products', ['stock_quantity' => 2]);
    }

    public function test_two_partial_refunds_complete_once_without_counting_failed_refunds(): void
    {
        $this->paid();
        $make = fn ($id, $amount, $status) => Refund::constructFrom(['id' => $id, 'object' => 'refund',
            'payment_intent' => 'pi_example', 'amount' => $amount, 'currency' => 'usd', 'status' => $status]);
        $one = $make('re_one', 1000, 'succeeded');
        $two = $make('re_two', 1820, 'succeeded');
        $failed = $make('re_failed', 2820, 'failed');
        $this->stripe->shouldReceive('storeRefunds')->andReturn([$one, $failed], [$two, $one, $failed]);
        $this->webhook('refund.updated', $one->toArray(), 'evt_first')->assertOk();
        $this->assertDatabaseHas('payment_attempts', ['refund_status' => 'review', 'refund_amount_minor' => 1000]);
        $charge = ['id' => 'ch_example', 'object' => 'charge', 'payment_intent' => 'pi_example'];
        $this->webhook('charge.refunded', $charge, 'evt_full')->assertOk();
        $this->webhook('charge.refunded', $charge, 'evt_full')->assertOk();
        $this->assertDatabaseHas('payment_attempts', ['refund_status' => 'succeeded', 'refund_amount_minor' => 2820]);
        $this->assertDatabaseHas('payments', ['payment_status' => 'refunded']);
        $this->assertDatabaseHas('orders', ['status' => 'cancelled']);
        $this->assertDatabaseHas('products', ['stock_quantity' => 3]);
    }
    public function test_two_checkouts_competing_for_the_last_unit(): void
    {
        $second = User::factory()->create();
        DB::table('products')->update(['stock_quantity' => 1]);
        DB::table('addresses')->insert(['user_id' => $second->id, 'label' => 'home', 'governorate' => 'A',
            'city' => 'A', 'area' => 'A', 'street' => 'A']);
        $cart = DB::table('carts')->insertGetId(['user_id' => $second->id]);
        DB::table('cart_items')->insert(['cart_id' => $cart, 'product_id' => 1, 'quantity' => 1]);

        // Both processes run the real checkout transaction against the same disposable database.
        $file = tempnam(sys_get_temp_dir(), 'wg-stock-');
        $workers = [];
        $database = null;
        $worker = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $argv[1],
    'database.connections.sqlite.url' => null, 'database.connections.sqlite.busy_timeout' => 10000,
    'database.connections.sqlite.transaction_mode' => 'IMMEDIATE']);
$user = App\Models\User::findOrFail($argv[2]);
$request = Illuminate\Http\Request::create('/api/user/orders', 'POST', [
    'address_id' => $user->addresses()->value('id'), 'recipient_name' => 'Fixture',
    'phone' => '0790000000', 'payment_method' => 'cash_on_delivery',
]);
$request->setUserResolver(fn () => $user);
echo "ready\n";
flush();
echo app(App\Http\Controllers\API\User\OrderController::class)->store($request)->getStatusCode();
PHP;
        try {
            $source = DB::connection()->getPdo();
            $source->exec('VACUUM INTO '.$source->quote($file));
            $database = new \PDO('sqlite:'.$file);
            $database->exec('BEGIN IMMEDIATE');
            foreach ([$this->owner->id, $second->id] as $id) {
                $process = new \Symfony\Component\Process\Process([PHP_BINARY, '-r', $worker, $file, (string) $id], base_path());
                $workers[] = $process;
                $process->start();
                $this->assertTrue($process->waitUntil(fn ($type, $text) => str_contains($text, 'ready')));
            }
            $database->exec('COMMIT');
            $statuses = [];
            foreach ($workers as $process) {
                $this->assertSame(0, $process->wait(), $process->getErrorOutput());
                $statuses[] = (int) substr(trim($process->getOutput()), -3);
            }
            sort($statuses);
            $this->assertSame([201, 422], $statuses);
            $this->assertEquals(0, $database->query('SELECT stock_quantity FROM products')->fetchColumn());
            $this->assertEquals(1, $database->query('SELECT COUNT(*) FROM orders')->fetchColumn());
        } finally {
            $database = null;
            foreach ($workers as $process) $process->stop();
            unlink($file);
        }
    }
    public function test_admin_catalog_validation_and_discounted_sort_order(): void
    {
        Sanctum::actingAs(\App\Models\Admin::create(['name' => 'Admin', 'email' => 'catalog@example.test', 'password' => 'test']));
        foreach ([['price' => '-1.00'], ['sale_price' => '18.00'], ['price' => '1.001']] as $invalid) {
            $this->patchJson('/api/admin/products/1', $invalid)->assertUnprocessable();
        }
        $this->patchJson('/api/admin/products/1/stock', ['quantity_change' => -4])->assertUnprocessable();
        DB::table('products')->insert(['name' => 'Discounted', 'category_id' => 1, 'description' => 'test',
            'price' => '30.00', 'sale_price' => '1.99', 'stock_quantity' => 1, 'sku' => 'sale', 'slug' => 'sale']);
        $this->getJson('/api/admin/products?sort_by=price&sort_order=asc')->assertOk()->assertJsonPath('data.data.0.sku', 'sale');
        $this->getJson('/api/user/products?sort=price_asc')->assertOk()->assertJsonPath('data.data.0.slug', 'sale');
    }

    public function test_over_refund_is_rejected_and_post_shipment_refund_leaves_inventory_unchanged(): void
    {
        $this->paid();
        Order::firstOrFail()->update(['status' => 'shipped']);
        $refund = ['id' => 're_full', 'object' => 'refund', 'status' => 'succeeded',
            'amount' => 2820, 'currency' => 'usd', 'payment_intent' => 'pi_example'];
        $this->stripe->shouldReceive('storeRefunds')->andReturn([Refund::constructFrom($refund),
            Refund::constructFrom(array_merge($refund, ['id' => 're_extra', 'amount' => 1]))], [Refund::constructFrom($refund)]);
        $this->webhook('refund.updated', $refund)->assertServerError();
        $this->assertDatabaseHas('payments', ['payment_status' => 'paid']);
        $this->webhook('refund.updated', $refund)->assertOk();
        $this->assertDatabaseHas('payments', ['payment_status' => 'refunded']);
        $this->assertDatabaseHas('products', ['stock_quantity' => 2]);
        $this->assertDatabaseHas('orders', ['status' => 'shipped']);
    }
}
