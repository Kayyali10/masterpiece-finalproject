
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('products')->where('stock_quantity', '<', 0)->exists()) {
            throw new \RuntimeException(
                'Negative product stock must be corrected first.'
            );
        }

        Schema::table('products', function (Blueprint $table) {

            $table->string('slug', 220)
                ->nullable()
                ->after('name');

            $table->string('sku', 50)
                ->nullable()
                ->after('slug');

            $table->decimal('sale_price', 10, 2)
                ->nullable()
                ->after('price');

            $table->unsignedInteger('stock_quantity')
                ->default(0)
                ->change();

            $table->unsignedInteger('low_stock_threshold')
                ->default(5)
                ->after('stock_quantity');

            $table->boolean('is_featured')
                ->default(false)
                ->after('is_active');

            $table->text('usage_instructions')
                ->nullable()
                ->after('description');

            $table->text('safety_warnings')
                ->nullable()
                ->after('usage_instructions');
        });

        // Generate slugs and SKUs for existing products
        DB::table('products')
            ->orderBy('id')
            ->chunkById(100, function ($products) {

                foreach ($products as $product) {

                    $base = Str::limit(
                        Str::slug($product->name) ?: 'product',
                        190,
                        ''
                    );

                    $slug = $base;
                    $counter = 1;

                    while (
                        DB::table('products')
                            ->where('slug', $slug)
                            ->exists()
                    ) {
                        $slug = $base . '-' . $counter++;
                    }

                    $sku = 'WG-' . str_pad(
                        $product->id,
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

                    DB::table('products')
                        ->where('id', $product->id)
                        ->update([
                            'slug' => $slug,
                            'sku' => $sku,
                        ]);
                }
            });

        Schema::table('products', function (Blueprint $table) {

            $table->string('slug', 220)
                ->nullable(false)
                ->change();

            $table->string('sku', 50)
                ->nullable(false)
                ->change();

            $table->unique('slug');
            $table->unique('sku');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {

            $table->dropUnique(['slug']);
            $table->dropUnique(['sku']);

            $table->dropColumn([
                'slug',
                'sku',
                'sale_price',
                'low_stock_threshold',
                'is_featured',
                'usage_instructions',
                'safety_warnings',
            ]);

            $table->integer('stock_quantity')
                ->default(0)
                ->change();
        });
    }
};
