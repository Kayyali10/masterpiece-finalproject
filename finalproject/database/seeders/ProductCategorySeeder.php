<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class ProductCategorySeeder extends Seeder
{
    public const CATEGORIES = [
        'Snake Protection' => ['الحماية من الأفاعي', 'وسائل الفحص والحواجز المادية للحد من دخول الأفاعي.', 8],
        'Scorpion Control' => ['مكافحة العقارب', 'أدوات للكشف عن العقارب وتقليل منافذ دخولها وأماكن اختبائها.', 8],
        'Spider Control' => ['مكافحة العناكب', 'أدوات للتنظيف والفحص وسدّ المنافذ التي تدخل منها العناكب.', 8],
        'Insect Control' => ['مكافحة الحشرات', 'حواجز ومصائد وأدوات لمراقبة الحشرات المنزلية والحد من وصولها.', 12],
        'Safety Equipment' => ['معدات السلامة', 'معدات للوقاية العامة والإضاءة أثناء العمل.', 7],
        'Home Protection' => ['حماية المنازل', 'مستلزمات لسدّ الفتحات وتنظيم التخزين داخل المنزل وحوله.', 7],
    ];

    public function plan(): array
    {
        $rows = StoreSeeder::csv('categories.csv', ['Category', 'Product count']);
        $categories = [];
        foreach ($rows as $row) {
            $key = $row['Category'];
            if (!isset(self::CATEGORIES[$key]) || isset($categories[$key])) {
                throw new RuntimeException("Unexpected or duplicate category: $key");
            }
            [$name, $description, $count] = self::CATEGORIES[$key];
            if ($row['Product count'] !== (string) $count) {
                throw new RuntimeException("Incorrect source count: $key");
            }
            $slug = Str::slug($key);
            $matches = ProductCategory::where('slug', $slug)->orWhere('name', $name)->lockForUpdate()->get();
            $category = $matches->first();
            if ($category && ($matches->count() !== 1 || $category->slug !== $slug
                || $category->name !== $name || !$category->is_active)) {
                throw new RuntimeException("Category name, slug or active status conflicts: $key");
            }
            $categories[$key] = $category ?? new ProductCategory([
                'name' => $name, 'slug' => $slug, 'description' => $description,
                'image' => null, 'is_active' => true,
            ]);
        }
        if (count($categories) !== count(self::CATEGORIES)) {
            throw new RuntimeException('Missing required catalog categories.');
        }
        return $categories;
    }

    public function createMissing(array $categories): int
    {
        $created = 0;
        foreach ($categories as $category) {
            if (!$category->exists) {
                $category->saveOrFail();
                $created++;
            }
        }
        return $created;
    }
}
