<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);
            $table->string('scientific_name', 150)->unique();

            $table->string('category', 50);
            $table->string('danger_level', 20);

            $table->string('image', 255)->nullable();
            $table->string('slug', 180)->unique();

            $table->boolean('is_published')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('species');
    }
};