<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShoppingCartPageTest extends TestCase
{
    public function test_cart_shell_uses_localized_existing_navigation(): void
    {
        foreach (['ar' => 'سلة التسوق', 'en' => 'Shopping Cart'] as $locale => $title) {
            $this->withCookie('user_locale', $locale)->get(route('user.store.cart'))
                ->assertOk()->assertSee($title)
                ->assertSee('id="store-cart-page"', false)
                ->assertSee('aria-current="step"', false)
                ->assertSee(route('user.store.index'), false);
        }
    }

    public function test_cart_changes_keep_authoritative_totals_and_ownership(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (preg_match('/create_(users|admins|product_categories|products|carts|cart_items)_table|update_products_table/', basename($file))) {
                (require $file)->up();
            }
        }
        $owner = User::factory()->create();
        $other = User::factory()->create();
        DB::table('product_categories')->insert(['name' => 'Sample']);
        DB::table('products')->insert(['category_id' => 1, 'name' => 'Sample', 'slug' => 'sample',
            'sku' => 'sample', 'description' => 'Sample', 'price' => '12.50', 'stock_quantity' => 3]);
        Sanctum::actingAs($owner);
        $this->postJson('/api/user/cart/items', ['product_id' => 1, 'quantity' => 2])
            ->assertOk()->assertJsonPath('data.subtotal', '25.00')->assertJsonPath('data.total_quantity', 2);
        $id = DB::table('cart_items')->value('id');
        $this->patchJson('/api/user/cart/items/'.$id, ['quantity' => 4])->assertUnprocessable();
        $this->getJson('/api/user/cart')->assertJsonPath('data.total_quantity', 2);
        Sanctum::actingAs($other);
        $this->patchJson('/api/user/cart/items/'.$id, ['quantity' => 1])->assertNotFound();
        $this->deleteJson('/api/user/cart/items/'.$id)->assertNotFound();
        Sanctum::actingAs($owner);
        $this->patchJson('/api/user/cart/items/'.$id, ['quantity' => 3])->assertOk()
            ->assertJsonPath('data.subtotal', '37.50')->assertJsonPath('data.items.0.subtotal', '37.50');
        $this->deleteJson('/api/user/cart/clear')->assertOk()
            ->assertJsonPath('data.total_quantity', 0)->assertJsonPath('data.can_checkout', false);
    }
}

