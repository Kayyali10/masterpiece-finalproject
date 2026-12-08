<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProductSeeder extends Seeder
{
    private const HEADERS = [
        'SKU', 'Image path', 'Product name (EN)', 'الاسم بالعربية', 'Category',
        'Demo price (JOD)', 'Description / safety note', 'Photo search (not verified)',
    ];

    // Synthetic stock for new demo records only.
    private const EXCEPTIONAL_STOCK = [2 => 2, 9 => 0, 13 => 4, 18 => 1, 24 => 0,
        26 => 5, 35 => 3, 39 => 2, 44 => 0, 50 => 4];

    public function plan(array $categories): array
    {
        $notes = StoreSeeder::csv('product-notes-ar.csv', [
            'sku', 'source_note', 'description', 'safety_warnings', 'usage_instructions', 'image_sha256',
        ]);
        if (count($notes) !== 50) {
            throw new RuntimeException('Expected exactly 50 Arabic product note records.');
        }
        $notes = array_column($notes, null, 'sku');
        $counts = array_fill_keys(array_keys($categories), 0);
        $products = $slugs = [];
        foreach (StoreSeeder::csv('products.csv', self::HEADERS) as $row) {
            $sku = $row['SKU'];
            $number = (int) substr($sku, 3);
            $category = $row['Category'];
            $name = $row['الاسم بالعربية'];
            $slug = Str::slug($row['Product name (EN)']);
            $price = $row['Demo price (JOD)'];
            $image = "products/$sku.webp";
            $note = $notes[$sku] ?? null;
            if ($number < 1 || $number > 50 || $sku !== sprintf('WG-%03d', $number) || isset($products[$sku])) {
                throw new RuntimeException("Unexpected or duplicate SKU: $sku");
            }
            if (!isset($categories[$category]) || !trim($name) || mb_strlen($name) > 200
                || !$slug || strlen($slug) > 220 || isset($slugs[$slug])
                || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $price) || !preg_match('/[1-9]/', $price)
                || $row['Image path'] !== $image || !$note || !trim($note['description'])
                || !$note['source_note'] || $note['source_note'] !== $row['Description / safety note']) {
                throw new RuntimeException("Invalid name, slug, category, price, image or translation: $sku");
            }
            foreach (['description', 'safety_warnings', 'usage_instructions'] as $field) {
                if (mb_strlen($note[$field]) > 10000) {
                    throw new RuntimeException("Text exceeds $field limit: $sku");
                }
            }
            $source = database_path("data/store/$image");
            $size = is_file($source) ? getimagesize($source) : false;
            if (!$size || $size[2] !== IMAGETYPE_WEBP || !$size[0] || !$size[1]) {
                throw new RuntimeException("Missing or invalid WebP: $sku");
            }
            $destination = Storage::disk('public')->path($image);
            $hash = hash_file('sha256', $source);
            if ($hash !== $note['image_sha256']) {
                throw new RuntimeException("Source image differs from the supplied catalog: $sku");
            }
            if (is_link($destination) || (file_exists($destination)
                && (!is_file($destination) || hash_file('sha256', $destination) !== $hash))) {
                throw new RuntimeException("Existing image conflicts: $image");
            }
            $matches = Product::where('sku', $sku)->orWhere('slug', $slug)->lockForUpdate()->get();
            $existing = $matches->first();
            if ($existing && ($matches->count() !== 1 || $existing->sku !== $sku
                || $existing->name !== $name || $existing->slug !== $slug
                || $existing->category_id != $categories[$category]->getKey())) {
                throw new RuntimeException("Existing SKU, slug or product identity conflicts: $sku");
            }
            $product = $existing ?? new Product([
                'sku' => $sku, 'slug' => $slug, 'name' => $name, 'price' => $price, 'image' => $image,
                'description' => $note['description'], 'safety_warnings' => $note['safety_warnings'] ?: null,
                'usage_instructions' => $note['usage_instructions'] ?: null, 'sale_price' => null,
                'stock_quantity' => self::EXCEPTIONAL_STOCK[$number] ?? (15 + ($number * 17) % 86),
                'low_stock_threshold' => 5, 'is_active' => true, 'is_featured' => false,
            ]);
            $products[$sku] = compact('product', 'category', 'image', 'hash', 'source');
            $slugs[$slug] = true;
            $counts[$category]++;
        }
        foreach (ProductCategorySeeder::CATEGORIES as $category => [, , $expected]) {
            if ($counts[$category] !== $expected) {
                throw new RuntimeException("Incorrect product count: $category");
            }
        }
        if (count($notes) !== 50 || count($products) !== 50) {
            throw new RuntimeException('Expected 50 products and 50 corresponding translations.');
        }
        return $products;
    }

    public function import(array $products, array $categories, array &$createdFiles): int
    {
        $disk = Storage::disk('public');
        if (!$disk->directoryExists('products') && !$disk->makeDirectory('products')) {
            throw new RuntimeException('Cannot create public products directory.');
        }
        $created = 0;
        foreach ($products as ['product' => $product, 'category' => $category, 'image' => $image,
            'source' => $source, 'hash' => $hash]) {
            $path = $disk->path($image);
            if (!file_exists($path)) {
                // Exclusive creation also protects files appearing after preflight.
                $out = fopen($path, 'xb');
                if (!$out) {
                    throw new RuntimeException("Cannot exclusively create $image");
                }
                $createdFiles[] = $image;
                try {
                    $bytes = file_get_contents($source);
                    if ($bytes === false || fwrite($out, $bytes) !== strlen($bytes) || !fflush($out)) {
                        throw new RuntimeException("Incomplete image copy: $image");
                    }
                } finally {
                    fclose($out);
                }
            }
            if (is_link($path) || hash_file('sha256', $path) !== $hash) {
                throw new RuntimeException("Image verification failed: $image");
            }
            if (!$product->exists) {
                $product->category()->associate($categories[$category]);
                $product->saveOrFail();
                $created++;
            }
        }
        return $created;
    }
}
