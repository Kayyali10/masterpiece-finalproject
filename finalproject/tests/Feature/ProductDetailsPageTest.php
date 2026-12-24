<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductDetailsPageTest extends TestCase
{
    public function test_product_details_shell_is_localized_and_uses_existing_store_navigation(): void
    {
        foreach (['ar' => 'تفاصيل المنتج', 'en' => 'Product Details'] as $locale => $title) {
            $this->withCookie('user_locale', $locale)->get(route('user.store.show', ['slug' => 'sample']))
                ->assertOk()
                ->assertSee($title)
                ->assertSee('id="product-detail"', false)
                ->assertSee('data-slug="sample"', false)
                ->assertSee('id="pd-image-viewer"', false)
                ->assertSee('id="product-information"', false)
                ->assertSee('id="related"', false)
                ->assertSee(route('user.store.index'), false);
        }
    }

    public function test_product_details_and_related_products_return_actual_visible_data(): void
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
            ['name' => 'Hidden', 'slug' => 'hidden', 'is_active' => false],
            ['name' => 'Other', 'slug' => 'other', 'is_active' => true],
        ]);

        foreach ([
            ['sample', 1, true, 3],
            ['related', 1, true, 2],
            ['sold-out', 1, true, 0],
            ['inactive', 1, false, 2],
            ['hidden-category', 2, true, 2],
            ['different-category', 3, true, 2],
        ] as [$slug, $category, $active, $stock]) {
            DB::table('products')->insert([
                'name' => $slug,
                'slug' => $slug,
                'sku' => $slug,
                'category_id' => $category,
                'is_active' => $active,
                'stock_quantity' => $stock,
                'price' => '24.00',
                'sale_price' => '18.50',
                'image' => 'products/sample.webp',
                'description' => 'Stored description',
                'usage_instructions' => 'Stored instructions',
                'safety_warnings' => 'Stored warning',
            ]);
        }

        $this->getJson('/api/user/products/sample')->assertOk()
            ->assertJsonPath('data.name', 'sample')
            ->assertJsonPath('data.description', 'Stored description')
            ->assertJsonPath('data.usage_instructions', 'Stored instructions')
            ->assertJsonPath('data.safety_warnings', 'Stored warning')
            ->assertJsonPath('data.image', 'products/sample.webp')
            ->assertJsonPath('data.price', '24.00')
            ->assertJsonPath('data.sale_price', '18.50')
            ->assertJsonPath('data.stock_quantity', 3)
            ->assertJsonPath('data.category.slug', 'field');

        $this->getJson('/api/user/products/sample/related')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'related');

        $this->getJson('/api/user/products/sold-out')->assertOk()
            ->assertJsonPath('data.stock_quantity', 0);

        foreach (['inactive', 'hidden-category', 'does-not-exist'] as $slug) {
            $this->getJson('/api/user/products/'.$slug)->assertNotFound();
            $this->getJson('/api/user/products/'.$slug.'/related')->assertNotFound();
        }
    }
}
