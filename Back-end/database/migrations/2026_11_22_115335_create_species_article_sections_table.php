<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species_article_sections', function (Blueprint $table) {
            $table->id();

            $table->foreignId('article_id')
                ->constrained('species_articles')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->string('title', 200);
            $table->longText('content');

            $table->integer('sort_order')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('species_article_sections');
    }
};