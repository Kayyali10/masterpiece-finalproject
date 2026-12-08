<?php

namespace Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class StoreSeeder extends Seeder
{
    public static function csv(string $file, array $headers): array
    {
        $stream = fopen(database_path("data/store/$file"), 'rb');
        if (!$stream) {
            throw new RuntimeException("Cannot open $file");
        }
        try {
            if (fread($stream, 3) !== "\xEF\xBB\xBF") {
                rewind($stream);
            }
            if (fgetcsv($stream, 0, ',', '"', '') !== $headers) {
                throw new RuntimeException("Unexpected headers in $file");
            }
            $rows = [];
            while (($values = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                if (count($values) !== count($headers) || !mb_check_encoding($values, 'UTF-8')) {
                    throw new RuntimeException("Invalid UTF-8 or column count in $file at record ".(count($rows) + 1));
                }
                $rows[] = array_combine($headers, $values);
            }
            return $rows;
        } finally {
            fclose($stream);
        }
    }

    private function verifyTarget(): void
    {
        $db = DB::connection();
        if (app()->environment('testing') && $db->getDriverName() === 'sqlite'
            && $db->getDatabaseName() === ':memory:' && $db->selectOne('PRAGMA database_list')->file === '') {
            return;
        }
        $host = $db->getConfig('host');
        if (!app()->environment(['local', 'testing']) || $db->getDriverName() !== 'mysql'
            || !in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || $db->getConfig('read') || $db->getConfig('write')
            || $db->selectOne('SELECT DATABASE() AS db', [], false)->db !== $db->getDatabaseName()) {
            throw new RuntimeException('StoreSeeder requires an approved loopback development MySQL database or isolated in-memory SQLite test.');
        }
        $target = "mysql://{$host}:{$db->getConfig('port')}/{$db->getDatabaseName()}";
        if (getenv('WILDGUARD_DEMO_TARGET') !== $target
            && (!$this->command?->input->isInteractive()
                || !$this->command->confirm("Approve synthetic demo inventory on $target?", false))) {
            throw new RuntimeException("Explicit target approval required for $target.");
        }
        $tables = $db->select("SELECT engine FROM information_schema.tables WHERE table_schema = DATABASE()
            AND table_name IN ('product_categories', 'products')", [], false);
        if (count($tables) !== 2 || collect($tables)->contains(fn ($table) => strtolower($table->engine) !== 'innodb')) {
            throw new RuntimeException('Both store tables must exist and support transactional rollback.');
        }
    }

    public function run(): void
    {
        $this->verifyTarget();
        $disk = Storage::disk('public');
        $root = realpath($disk->path(''));
        $directory = $disk->path('products');
        if (config('filesystems.disks.public.driver') !== 'local' || !$root
            || is_link($directory) || (file_exists($directory) && realpath($directory) !== $root.DIRECTORY_SEPARATOR.'products')) {
            throw new RuntimeException('Expected a local public disk with an ordinary products directory.');
        }
        $lock = fopen(sys_get_temp_dir().'/wildguard-store-'.sha1($root).'.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Cannot acquire exclusive store import lock.');
        }
        $files = [];
        try {
            [$categories, $products] = Model::withoutEvents(function () use (&$files) {
                return $this->importCatalog($files);
            });
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
        $this->command?->info(sprintf(
            'Catalog categories: %d created, %d reused. Products: %d created, %d skipped. Images: %d copied, %d reused.',
            $categories, 6 - $categories, $products, 50 - $products, count($files), 50 - count($files)
        ));
    }

    private function importCatalog(array &$files): array
    {
        $categories = new ProductCategorySeeder();
        $products = new ProductSeeder();
        try {
            return DB::transaction(function () use ($categories, $products, &$files) {
                $categoryPlan = $categories->plan();
                $productPlan = $products->plan($categoryPlan);
                return [
                    $categories->createMissing($categoryPlan),
                    $products->import($productPlan, $categoryPlan, $files),
                ];
            });
        } catch (Throwable $error) {
            $failed = [];
            foreach (array_reverse($files) as $file) {
                if (!Storage::disk('public')->delete($file)) {
                    $failed[] = $file;
                }
            }
            if ($failed) {
                throw new RuntimeException('Rollback could not remove: '.implode(', ', $failed), 0, $error);
            }
            throw $error;
        }
    }
}
