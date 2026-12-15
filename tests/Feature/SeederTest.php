<?php

namespace Schoolees\Psgc\Tests\Feature;

use Database\Seeders\PSGCSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Schoolees\Psgc\Support\PsgcCache;
use Schoolees\Psgc\Tests\TestCase;

class SeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        require_once __DIR__ . '/../../database/seeders/PSGCSeeder.php';

        $disk = Storage::fake('local');
        config()->set('psgc.resources_path', $disk->path('psgc'));
        config()->set('psgc.cache.enabled', true);
        config()->set('psgc.cache.store', 'array');

        $disk->put('psgc/regions.json', '[{"code":"R","name":"Region","short_name":"R"}]');
        $disk->put('psgc/provinces.json', '[{"code":"P","name":"Province","region_code":"R"}]');
        $disk->put('psgc/cities.json', json_encode([[
            'code' => 'C',
            'name' => 'City',
            'region_code' => 'R',
            'province_code' => 'P',
            'is_city' => true,
            'city_class' => 'HUC',
        ]]));
        $disk->put('psgc/barangays.json', '[{"code":"B","name":"Barangay","city_code":"C"}]');

        DB::table('regions')->insert(['code' => 'OLD', 'name' => 'Existing region']);
    }

    public function test_bad_replacement_files_preserve_existing_data(): void
    {
        $files = ['{', '[]', '{"code":"B"}', '[{"name":"B"}]', '[{"code":"B","name":" "}]'];
        foreach ($files as $invalid) {
            Storage::disk('local')->put('psgc/barangays.json', $invalid);

            try {
                (new PSGCSeeder())->run();
                $this->fail('Expected the invalid dataset to be rejected.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('barangays.json', $exception->getMessage());
            }

            $this->assertDatabaseHas('regions', ['code' => 'OLD']);
            $this->assertDatabaseMissing('regions', ['code' => 'R']);
            $this->assertSame(0, PsgcCache::version());
        }
    }

    public function test_database_failure_rolls_back_the_whole_import(): void
    {
        Storage::disk('local')->put('psgc/barangays.json', '[{"code":"B","name":"Barangay","city_code":null}]');

        try {
            (new PSGCSeeder())->run();
            $this->fail('The database should reject a null city_code.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('city_code', $exception->getMessage());
        }

        $this->assertDatabaseHas('regions', ['code' => 'OLD']);
        $this->assertDatabaseMissing('regions', ['code' => 'R']);
        $this->assertDatabaseCount('cities', 0);
        $this->assertSame(0, PsgcCache::version());
    }

    public function test_successful_replacement_normalizes_cities_and_invalidates_cache(): void
    {
        (new PSGCSeeder())->run();

        $this->assertDatabaseMissing('regions', ['code' => 'OLD']);
        $this->assertDatabaseHas('cities', ['code' => 'C', 'province_code' => null]);
        $this->assertDatabaseHas('barangays', ['code' => 'B']);
        $this->assertSame(1, PsgcCache::version());
    }

    public function test_rolling_back_an_outer_transaction_keeps_the_cache_version(): void
    {
        DB::beginTransaction();
        try {
            (new PSGCSeeder())->run();
            $this->assertDatabaseHas('regions', ['code' => 'R']);
            $this->assertSame(0, PsgcCache::version());
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseHas('regions', ['code' => 'OLD']);
        $this->assertSame(0, PsgcCache::version());
    }

    public function test_merge_retains_other_rows_without_accessing_a_disabled_cache(): void
    {
        config()->set('psgc.truncate_before_seed', false);
        config()->set('psgc.cache.enabled', false);
        config()->set('psgc.cache.store', 'unconfigured');

        (new PSGCSeeder())->run();

        $this->assertDatabaseHas('regions', ['code' => 'OLD']);
        $this->assertDatabaseHas('regions', ['code' => 'R']);
    }
}
