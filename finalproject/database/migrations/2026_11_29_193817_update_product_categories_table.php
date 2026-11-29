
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
        Schema::table('product_categories', function (Blueprint $table) {
            $table->string('slug', 180)
                ->nullable()
                ->after('name');
        });

        // Generate slugs for existing categories
        DB::table('product_categories')
            ->orderBy('id')
            ->chunkById(100, function ($categories) {

                foreach ($categories as $category) {

                    $base = Str::limit(
                        Str::slug($category->name) ?: 'category',
                        150,
                        ''
                    );

                    $slug = $base;
                    $counter = 1;

                    while (
                        DB::table('product_categories')
                            ->where('slug', $slug)
                            ->exists()
                    ) {
                        $slug = $base . '-' . $counter++;
                    }

                    DB::table('product_categories')
                        ->where('id', $category->id)
                        ->update([
                            'slug' => $slug,
                        ]);
                }
            });

        Schema::table('product_categories', function (Blueprint $table) {
            $table->string('slug', 180)
                ->nullable(false)
                ->change();

            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
