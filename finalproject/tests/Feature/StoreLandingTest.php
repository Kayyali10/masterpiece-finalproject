<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StoreLandingTest extends TestCase
{
    public function test_landing_exposes_localized_catalog_actions_and_keeps_cart_private(): void
    {
        foreach (['ar' => 'استكشف التصنيفات', 'en' => 'Explore Categories'] as $locale => $label) {
            $this->withCookie('user_locale', $locale)->get(route('user.store.index'))
                ->assertOk()->assertSee($label)
                ->assertSee('href="#catalog"', false)
                ->assertSee('id="store-filter"', false)
                ->assertSee('id="product-grid"', false)
                ->assertSee('id="store-cart-drawer"', false)
                ->assertSee(route('user.encyclopedia.index'), false);
        }

        $this->postJson('/api/user/cart/items', ['product_id' => 1, 'quantity' => 1])->assertUnauthorized();
    }

    public function test_featured_products_and_catalog_respect_visibility_and_stock(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (preg_match('/(create|update)_(product_categories|products)_table/', basename($file))) {
                (require $file)->up();
            }
        }
        foreach ([1, 0] as $active) {
            DB::table('product_categories')->insert(['name' => "Category $active",
                'slug' => "category-$active", 'is_active' => $active]);
        }
        foreach (['visible', 'sold-out', 'inactive', 'hidden-category'] as $slug) {
            DB::table('products')->insert([
                'name' => $slug, 'slug' => $slug, 'sku' => $slug, 'description' => 'Sample',
                'is_featured' => true, 'price' => '15.00', 'sale_price' => '12.50',
                'stock_quantity' => $slug === 'sold-out' ? 0 : 2, 'is_active' => $slug !== 'inactive',
                'category_id' => $slug === 'hidden-category' ? 2 : 1,
            ]);
        }

        $this->getJson('/api/user/products/featured?limit=4')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'visible')->assertJsonPath('data.0.sale_price', '12.50');
        $this->getJson('/api/user/products?category_slug=category-1')->assertJsonPath('data.total', 2);
        $this->getJson('/api/user/products?in_stock=0')->assertJsonPath('data.data.0.slug', 'sold-out');
        $this->getJson('/api/user/products/visible')->assertOk();
        $this->getJson('/api/user/products/hidden-category')->assertNotFound();
        $this->get('/store/visible')->assertOk()->assertSee('id="product-detail"', false);
    }
}
