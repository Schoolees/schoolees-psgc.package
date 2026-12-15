<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Schoolees\Psgc\Support\PsgcCache;

class PSGCSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            if (config('psgc.truncate_before_seed', true)) {
                $this->truncateConfiguredTables();
            }

            $this->seedTables();

            if (PsgcCache::enabled()) {
                DB::afterCommit(static fn () => PsgcCache::flush());
            }
        });
    }

    protected function seedTables(): void
    {
        $this->seed(
            config('psgc.tables.regions', 'regions'),
            'psgc/regions.json',
            ['code'],
            ['name', 'short_name', 'updated_at']
        );
        $this->seed(
            config('psgc.tables.provinces', 'provinces'),
            'psgc/provinces.json',
            ['code'],
            ['name', 'region_code', 'updated_at']
        );
        $this->seed(
            config('psgc.tables.cities', 'cities'),
            'psgc/cities.json',
            ['code'],
            ['name', 'region_code', 'province_code', 'is_city', 'city_class', 'updated_at']
        );
        $this->seed(
            config('psgc.tables.barangays', 'barangays'),
            'psgc/barangays.json',
            ['code'],
            ['name', 'city_code', 'updated_at']
        );
    }

    protected function seed(
        string $table,
        string $path,
        array $keys,
        array $updates,
        int $chunkSize = 3000
    ): void {
        $rows = $this->readJsonArray($path);

        if ($table === config('psgc.tables.cities', 'cities')) {
            $this->normalizeCities($rows);
        }

        $now = now();
        $count = count($rows);

        for ($start = 0; $start < $count; $start += $chunkSize) {
            $chunk = array_slice($rows, $start, $chunkSize);
            foreach ($chunk as &$row) {
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
            }
            unset($row);

            DB::table($table)->upsert($chunk, $keys, $updates);
        }
    }

    /**
     * Force null province_code for HUC/ICC and empty values.
     */
    protected function normalizeCities(array &$rows): void
    {
        foreach ($rows as &$r) {
            $pc = $r['province_code'] ?? null;

            if ($pc === '' || $pc === '0') {
                $r['province_code'] = null;
            }

            if (isset($r['city_class']) && in_array($r['city_class'], ['HUC', 'ICC'], true)) {
                $r['province_code'] = null;
            }
        }
        unset($r);
    }

    protected function readJsonArray(string $path): array
    {
        $relativePath = ltrim($path, '/'); // e.g. "psgc/regions.json"

        $resourceBasePath = rtrim((string) config('psgc.resources_path', base_path('resources/psgc')), '/');
        $resourcePath = $resourceBasePath . '/' . basename($relativePath);
        if (is_file($resourcePath)) {
            $contents = file_get_contents($resourcePath);
        } elseif (Storage::disk('local')->exists($relativePath)) {
            $contents = Storage::disk('local')->get($relativePath);
            $resourcePath = "storage/app/{$relativePath}";
        } else {
            throw new RuntimeException("Missing file: {$resourcePath} or storage/app/{$relativePath}");
        }

        if (! is_string($contents)) {
            throw new RuntimeException("Could not read {$resourcePath}");
        }

        $rows = json_decode($contents, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException("Invalid JSON in {$resourcePath}: " . json_last_error_msg());
        }

        if (! is_array($rows) || ! array_is_list($rows) || ! str_starts_with(ltrim($contents), '[')) {
            throw new RuntimeException("Expected a JSON array in {$resourcePath}");
        }

        if ($rows === [] && config('psgc.truncate_before_seed', true)) {
            throw new RuntimeException("Cannot replace PSGC data with an empty dataset in {$resourcePath}");
        }

        foreach ($rows as $index => $row) {
            $code = $row['code'] ?? null;
            $name = $row['name'] ?? null;
            if ((! is_string($code) && ! is_int($code)) || trim((string) $code) === '') {
                throw new RuntimeException("Invalid code at index {$index} in {$resourcePath}");
            }
            if (! is_string($name) || trim($name) === '') {
                throw new RuntimeException("Invalid name at index {$index} in {$resourcePath}");
            }
        }

        return $rows;
    }

    protected function truncateConfiguredTables(): void
    {
        $tables = [
            config('psgc.tables.barangays', 'barangays'),
            config('psgc.tables.cities', 'cities'),
            config('psgc.tables.provinces', 'provinces'),
            config('psgc.tables.regions', 'regions'),
        ];

        // TRUNCATE implicitly commits on MySQL. DELETE keeps all four replacements atomic.
        foreach ($tables as $table) {
            DB::table((string) $table)->delete();
        }
    }
}
