<?php

namespace Schoolees\Psgc\Tests\Feature;

use Database\Seeders\PSGCSeeder;
use Illuminate\Support\Facades\DB;
use Schoolees\Psgc\Tests\TestCase;

class BundledDatasetTest extends TestCase
{
    public function test_bundled_psgc_data_matches_the_september_2026_release(): void
    {
        require_once __DIR__ . '/../../database/seeders/PSGCSeeder.php';

        config()->set('psgc.resources_path', __DIR__ . '/../../resources/psgc');
        (new PSGCSeeder())->run();

        $this->assertDatabaseCount('regions', 18);
        $this->assertDatabaseCount('provinces', 82);
        $this->assertSame(149, DB::table('cities')->where('is_city', true)->count());
        $this->assertSame(1493, DB::table('cities')->where('is_city', false)->count());
        $this->assertDatabaseCount('barangays', 42010);

        $this->assertDatabaseHas('provinces', ['code' => '0906600000', 'region_code' => '0900000000']);
        $this->assertDatabaseMissing('provinces', ['code' => '1906600000']);
        $this->assertSame(19, DB::table('cities')->where('province_code', '0906600000')->count());
        $this->assertSame(410, DB::table('barangays')
            ->join('cities', 'cities.code', '=', 'barangays.city_code')
            ->where('cities.province_code', '0906600000')->count());

        $this->assertDatabaseMissing('barangays', ['code' => '0401007038']);
        $this->assertDatabaseHas('barangays', ['code' => '0401007019', 'name' => 'Dacanlao']);
        $this->assertDatabaseHas('cities', ['code' => '1102324000', 'name' => 'Sawata']);
        $this->assertDatabaseHas('barangays', ['code' => '1102324013', 'name' => 'Poblacion']);
        $this->assertDatabaseHas('barangays', ['code' => '1001322005', 'name' => 'Lambagan']);

        $this->getJson('/psgc/barangays?city_code=1381500000')->assertOk()->assertJsonPath('recordsTotal', 38);
        $this->getJson('/psgc/barangays?city_code=1380300000')->assertOk()->assertJsonPath('recordsTotal', 23);
        $this->assertSame(63, DB::table('barangays')->where('city_code', 'like', '19999%')->count());
        $this->assertDatabaseHas('barangays', ['code' => '1999901001', 'city_code' => '1999901000']);
        $this->assertDatabaseHas('cities', ['code' => '1999901000', 'province_code' => null]);
        $this->assertDatabaseHas('cities', ['code' => '0990101000', 'province_code' => null]);
    }
}
