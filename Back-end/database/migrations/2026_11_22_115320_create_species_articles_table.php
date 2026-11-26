<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species_articles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('species_id')
                ->unique()
                ->constrained('species')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->string('title', 200);
            $table->text('description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('species_articles');
    }
};