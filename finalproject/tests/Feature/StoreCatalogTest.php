<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StoreCatalogTest extends TestCase
{
    public function test_catalog_is_embedded_in_the_existing_localized_store(): void
    {
        foreach (['ar' => 'جميع المنتجات', 'en' => 'All Products'] as $locale => $title) {
            $this->withCookie('user_locale', $locale)->get(route('user.store.index'))
                ->assertOk()
                ->assertSee($title)
                ->assertSee('id="featured"', false)
                ->assertSee('id="catalog-active"', false)
                ->assertSee('id="catalog-filter-title"', false)
                ->assertSee('id="mobile-filter"', false)
                ->assertSee('data-view="list"', false)
                ->assertSee('data-view="grid"', false)
                ->assertSee('id="catalog-page-range"', false);
        }
    }

    public function test_catalog_combines_supported_filters_and_paginates_visible_products(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (preg_match('/(create|update)_(product_categories|products)_table/', basename($file))) {
                (require $file)->up();
            }
        }

        DB::table('product_categories')->insert([
            ['name' => 'Field', 'slug' => 'field', 'is_active' => true],
            ['name' => 'Private', 'slug' => 'private', 'is_active' => false],
        ]);
        foreach ([
            ['field-a', 30, null, 1, 1, true],
            ['field-b', 40, 10, 1, 3, true],
            ['field-c', 15, null, 1, 1, true],
            ['field-d', 4, null, 1, 0, true],
            ['field-e', 3, null, 1, 5, false],
            ['field-f', 2, null, 2, 5, true],
        ] as [$slug, $price, $sale, $category, $stock, $active]) {
            DB::table('products')->insert([
                'name' => $slug,
                'slug' => $slug,
                'sku' => $slug,
                'description' => 'Sample',
                'price' => $price,
                'sale_price' => $sale,
                'category_id' => $category,
                'stock_quantity' => $stock,
                'is_active' => $active,
            ]);
        }

        $query = '/api/user/products?search=field&category_slug=field&in_stock=1&sort=price_asc&per_page=2';
        $this->getJson($query)->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.current_page', 1)
            ->assertJsonPath('data.from', 1)
            ->assertJsonPath('data.to', 2)
            ->assertJsonPath('data.data.0.slug', 'field-b')
            ->assertJsonPath('data.data.1.slug', 'field-c');
        $this->getJson($query.'&page=2')->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.current_page', 2)
            ->assertJsonPath('data.from', 3)
            ->assertJsonPath('data.to', 3)
            ->assertJsonPath('data.data.0.slug', 'field-a');
        $this->getJson('/api/user/products?category_slug=field&in_stock=0')->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.slug', 'field-d');
        $this->getJson('/api/user/products?min_price=30&max_price=10')->assertUnprocessable()
            ->assertJsonValidationErrors('max_price');
    }
}
