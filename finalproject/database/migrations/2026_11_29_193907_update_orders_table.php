
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {

            $table->dropForeign(['address_id']);
        });

        Schema::table('orders', function (Blueprint $table) {

            $table->unsignedBigInteger('address_id')
                ->nullable()
                ->change();

            $table->foreign('address_id')
                ->references('id')
                ->on('addresses')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->string('recipient_name', 255)
                ->nullable()
                ->after('order_number');

            $table->decimal('subtotal', 10, 2)
                ->default(0)
                ->after('recipient_name');

            $table->decimal('shipping_fee', 10, 2)
                ->default(0)
                ->after('subtotal');

            $table->timestamp('delivered_at')
                ->nullable()
                ->after('status');

            $table->timestamp('cancelled_at')
                ->nullable()
                ->after('delivered_at');

            $table->text('cancellation_reason')
                ->nullable()
                ->after('cancelled_at');
        });

        // Backfill existing orders
        DB::table('orders')
            ->orderBy('id')
            ->chunkById(100, function ($orders) {

                foreach ($orders as $order) {

                    $recipientName = DB::table('users')
                        ->where('id', $order->user_id)
                        ->value('name');

                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update([
                            'recipient_name' => $recipientName,
                            'subtotal' => $order->total_amount,
                            'shipping_fee' => 0,
                        ]);
                }
            });

        Schema::table('orders', function (Blueprint $table) {

            $table->string('recipient_name', 255)
                ->nullable(false)
                ->change();
        });
    }

    public function down(): void
    {
        // Prevent an unsafe rollback
        if (DB::table('orders')->whereNull('address_id')->exists()) {

            throw new \RuntimeException(
                'Cannot rollback orders with deleted addresses.'
            );
        }

        Schema::table('orders', function (Blueprint $table) {

            $table->dropForeign(['address_id']);
        });

        Schema::table('orders', function (Blueprint $table) {

            $table->unsignedBigInteger('address_id')
                ->nullable(false)
                ->change();

            $table->foreign('address_id')
                ->references('id')
                ->on('addresses')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->dropColumn([
                'recipient_name',
                'subtotal',
                'shipping_fee',
                'delivered_at',
                'cancelled_at',
                'cancellation_reason',
            ]);
        });
    }
};
