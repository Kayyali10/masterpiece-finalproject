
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
        // 1. Add the new foreign key column

        Schema::table('species', function (Blueprint $table) {

            $table->foreignId('category_id')
                ->nullable()
                ->after('scientific_name')
                ->constrained('species_categories')
                ->restrictOnDelete();

        });


        // 2. Retrieve all existing categories

        $categories = DB::table('species')
            ->distinct()
            ->pluck('category')
            ->merge(['snake', 'scorpion'])
            ->unique();


        // 3. Create categories and migrate existing species

        foreach ($categories as $category) {

            $baseSlug = Str::slug($category) ?: 'category';

            $slug = $baseSlug;

            $counter = 1;

            while (
                DB::table('species_categories')
                    ->where('slug', $slug)
                    ->exists()
            ) {
                $slug = $baseSlug . '-' . $counter++;
            }

            $categoryId = DB::table('species_categories')
                ->where('name', $category)
                ->value('id');

            if (!$categoryId) {

                $categoryId = DB::table('species_categories')
                    ->insertGetId([

                        'name' => $category,

                        'slug' => $slug,

                        'is_active' => true,

                        'created_at' => now(),

                        'updated_at' => now(),

                    ]);

            }

            DB::table('species')
                ->where('category', $category)
                ->update([
                    'category_id' => $categoryId,
                ]);

        }


        // 4. Make the category relationship required

        Schema::table('species', function (Blueprint $table) {

            $table->unsignedBigInteger('category_id')
                ->nullable(false)
                ->change();

        });


        // 5. Remove the old category column

        Schema::table('species', function (Blueprint $table) {

            $table->dropColumn('category');

        });

    }


    public function down(): void
    {
        // 1. Restore the old column

        Schema::table('species', function (Blueprint $table) {

            $table->string('category', 50)
                ->nullable()
                ->after('scientific_name');

        });


        // 2. Restore category names

        $categories = DB::table('species_categories')->get();

        foreach ($categories as $category) {

            DB::table('species')
                ->where('category_id', $category->id)
                ->update([
                    'category' => $category->name,
                ]);

        }


        // 3. Make the old column required

        Schema::table('species', function (Blueprint $table) {

            $table->string('category', 50)
                ->nullable(false)
                ->change();

        });


        // 4. Remove the foreign key and new column

        Schema::table('species', function (Blueprint $table) {

            $table->dropConstrainedForeignId('category_id');

        });

    }
};
