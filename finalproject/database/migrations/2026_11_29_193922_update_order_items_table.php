
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('order_items')->where('quantity', '<=', 0)->exists()) {
            throw new \RuntimeException(
                'Invalid order item quantities must be corrected first.'
            );
        }

        Schema::table('order_items', function (Blueprint $table) {

            $table->string('product_name', 200)
                ->nullable()
                ->after('product_id');

            $table->string('product_sku', 50)
                ->nullable()
                ->after('product_name');

            $table->unsignedInteger('quantity')
                ->change();
        });

        // Backfill existing order items
        DB::table('order_items')
            ->orderBy('id')
            ->chunkById(100, function ($items) {

                foreach ($items as $item) {

                    $product = DB::table('products')
                        ->where('id', $item->product_id)
                        ->first();

                    DB::table('order_items')
                        ->where('id', $item->id)
                        ->update([
                            'product_name' => $product->name,
                            'product_sku' => $product->sku,
                        ]);
                }
            });

        Schema::table('order_items', function (Blueprint $table) {

            $table->string('product_name', 200)
                ->nullable(false)
                ->change();

            $table->string('product_sku', 50)
                ->nullable(false)
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {

            $table->dropColumn([
                'product_name',
                'product_sku',
            ]);

            $table->integer('quantity')
                ->change();
        });
    }
};
