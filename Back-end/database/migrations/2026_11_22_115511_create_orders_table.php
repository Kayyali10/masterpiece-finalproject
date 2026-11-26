<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('address_id')
                ->constrained('addresses')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->string('order_number', 50)->unique();

            $table->decimal('total_amount', 10, 2);

            $table->text('shipping_address');

            $table->string('phone', 20);

            $table->string('status', 30)->default('pending');

            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};