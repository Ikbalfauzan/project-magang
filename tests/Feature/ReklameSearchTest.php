<?php

namespace Tests\Feature;

use App\Models\Reklame;
use App\Models\User;
use App\Services\GoogleSheetReklameSync;
use Database\Seeders\ReklameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReklameSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Prevent automatic live HTTP calls during standard feature tests
        Cache::put(GoogleSheetReklameSync::CACHE_COOLDOWN_KEY, true, now()->addMinutes(5));

        $this->actingAs(User::factory()->create());
    }

    public function test_dashboard_renders_successfully(): void
    {
        $this->seed(ReklameSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('VISUAL DASHBOARD');
        $response->assertSee('Radius 200 Meter');
        $response->assertSee('Perbarui Data Sheet');
        $response->assertSee('Tambah Titik Baru');
        $response->assertSee('Peta Radar Reklame');
        $response->assertSee('Efek Radar: Aktif');
        $response->assertSee('Ikuti Lokasi Saya');
        $response->assertSee('reklame-pin-pulse');
        $response->assertSee('Daftar Reklame Terdeteksi di Sekitar:');
        $response->assertSee('Riwayat Pencarian:');
    }

    public function test_search_filters_within_200m_radius_circle_and_sorts_by_distance(): void
    {
        $this->seed(ReklameSeeder::class);

        $response = $this->getJson('/reklames/search?koordinat=-6.31030,%20107.29317');

        $response->assertStatus(200);
        $response->assertJsonPath('radius_m', 200);
        $response->assertJsonPath('count', 6);

        $results = $response->json('results');
        $this->assertCount(6, $results);

        $owners = array_column($results, 'owner_name');
        $this->assertSame(['IQBAL', 'ANDI PRATAMA', 'ILHAM', 'BAYU', 'SITI RAHMA', 'BUDI SANTOSO'], $owners);

        $distances = array_column($results, 'distance_m');
        $sortedDistances = $distances;
        sort($sortedDistances);
        $this->assertSame($sortedDistances, $distances);
    }

    public function test_search_by_place_name_uses_geocoder(): void
    {
        $this->seed(ReklameSeeder::class);

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                [
                    'name' => 'Alun-Alun Karawang',
                    'display_name' => 'Alun-Alun Karawang, Karawang Barat, Jawa Barat',
                    'lat' => '-6.31030',
                    'lon' => '107.29317',
                ],
            ], 200),
        ]);

        $response = $this->getJson('/reklames/search?q=Alun-Alun%20Karawang');

        $response->assertStatus(200);
        $response->assertJsonPath('count', 6);
        $response->assertJsonPath('location_name', 'Alun-Alun Karawang, Karawang Barat, Jawa Barat');
    }

    public function test_search_by_owner_name_falls_back_to_local_database(): void
    {
        $this->seed(ReklameSeeder::class);

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([], 200),
        ]);

        $response = $this->getJson('/reklames/search?q=IQBAL');

        $response->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, $response->json('count'));
        $this->assertSame('IQBAL', $response->json('results.0.owner_name'));
    }

    public function test_suggest_returns_matching_local_and_place_results(): void
    {
        $this->seed(ReklameSeeder::class);

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                [
                    'name' => 'Jl. Kertabumi',
                    'display_name' => 'Jl. Kertabumi, Karawang Barat, Jawa Barat',
                    'lat' => '-6.31000',
                    'lon' => '107.29332',
                ],
            ], 200),
        ]);

        $response = $this->getJson('/reklames/suggest?q=IQBAL');

        $response->assertStatus(200);
        $suggestions = $response->json('suggestions');
        $this->assertNotEmpty($suggestions);
        $this->assertSame('reklame', $suggestions[0]['type']);
        $this->assertSame('IQBAL', $suggestions[0]['label']);
    }

    public function test_search_rejects_empty_query(): void
    {
        $response = $this->getJson('/reklames/search?q=');

        $response->assertStatus(422);
    }

    public function test_can_create_and_delete_reklame(): void
    {
        $storeResponse = $this->postJson('/reklames', [
            'owner_name' => 'TEST PEMILIK',
            'size' => '4 x 8 x 1 muka',
            'latitude' => -6.31030,
            'longitude' => 107.29317,
            'address' => 'Jl. Contoh No. 1',
        ]);

        $storeResponse->assertStatus(201);
        $id = $storeResponse->json('data.id');

        $this->assertDatabaseHas('reklames', [
            'id' => $id,
            'owner_name' => 'TEST PEMILIK',
            'source' => 'manual',
        ]);

        $deleteResponse = $this->deleteJson("/reklames/{$id}");
        $deleteResponse->assertStatus(200);

        $this->assertDatabaseMissing('reklames', [
            'id' => $id,
        ]);
    }

    public function test_sync_parses_confirmed_dms_and_decimal_rows_and_preserves_manual_records(): void
    {
        Reklame::query()->create([
            'source' => 'manual',
            'owner_name' => 'MANUAL USER',
            'size' => '2 x 2 x 1 muka',
            'latitude' => -6.31000,
            'longitude' => 107.30000,
        ]);

        Reklame::query()->create([
            'source' => 'sheet',
            'external_key' => 'OLD.RESI.99',
            'owner_name' => 'STALE SHEET ROW',
            'size' => '1 x 1',
            'latitude' => -6.31000,
            'longitude' => 107.30000,
        ]);

        $csv = implode("\n", [
            'PERCEPATAN REKOMENDASI TEKNIS REKLAME 2026,,,,,,,,,,,,,',
            'No,Nomor Resi,Jenis Permohonan Reklame,Nama Pemohon / Perusahaan,Kategori Pemohon,Masa Proses ,Ukuran / Spesifikasi,Luas/Besaran,Tanggal Masuk,Petugas,Status,Catatan / Keterangan Tambahan,TITIK KOORDINAT,Link BA',
            '1,OL.I.59.26,Izin,SIGIT BUDI,Badan Usaha,14 Hari,"2.5 x 2.6 m",,2025-01-21,Addy,Dikembalikan,"6°24\'32.8""S 107°28\'32.0""E",,',
            '2,OL.I.140.26,Izin,Deni Satria,Badan Usaha,10 Hari,3M X 1M X 2MK,,2025-01-21,Mona,Konfirmasi,"6°23\'50.1""S 107°28\'12.5""E",,',
            '3,OL.I.275.26,Izin,"FRANKY M MARTONO, SE",Badan Usaha,10 Hari,6.95 m x 2.9 m,,2025-01-21,Mona,KOnfirmasi,">25m | 6°18\'22.9""S 107°16\'37.1""E",,',
            '4,OL.II.2012.26,Izin,MULYONO,Badan Usaha,10 Hari,2.00 m x 1.00 m,,2025-01-21,Addy,konfirmasi,"-6.322633712866085, 107.33818808177848",,',
            '5,OL.X.10487.26,Izin,Aulia Rachman,Badan Usaha,10 Hari,2m x 0.4m,,2025-01-21,Addy,Konfirmasi,,OL.X.10487.26 Aulia Rachman,',
        ]);

        Http::fake([
            'docs.google.com/*' => Http::response($csv, 200),
        ]);

        $response = $this->postJson('/reklames/sync');

        $response->assertStatus(200);
        $response->assertJsonPath('synced_count', 3);
        $response->assertJsonPath('total_database_count', 4);

        $this->assertDatabaseHas('reklames', ['external_key' => 'OL.I.140.26', 'owner_name' => 'Deni Satria']);
        $this->assertDatabaseHas('reklames', ['external_key' => 'OL.I.275.26', 'owner_name' => 'FRANKY M MARTONO, SE']);
        $this->assertDatabaseHas('reklames', ['external_key' => 'OL.II.2012.26', 'owner_name' => 'MULYONO']);
        $this->assertDatabaseHas('reklames', ['owner_name' => 'MANUAL USER', 'source' => 'manual']);

        $this->assertDatabaseMissing('reklames', ['external_key' => 'OL.I.59.26']); // Dikembalikan excluded
        $this->assertDatabaseMissing('reklames', ['external_key' => 'OL.X.10487.26']); // No valid coords
        $this->assertDatabaseMissing('reklames', ['external_key' => 'OLD.RESI.99']); // Stale removed
    }

    public function test_search_returns_exact_street_view_url_and_handles_photo_upload_and_delete(): void
    {
        Storage::fake('public');

        $reklame = Reklame::query()->create([
            'source' => 'sheet',
            'external_key' => 'OL.TEST.1',
            'owner_name' => 'TEST STREET VIEW',
            'size' => '4 x 6 x 2 muka',
            'latitude' => -6.3091111,
            'longitude' => 107.3000833,
        ]);

        $searchBefore = $this->getJson('/reklames/search?koordinat=-6.3091111,%20107.3000833');
        $searchBefore->assertStatus(200);
        $searchBefore->assertJsonPath('results.0.photo_url', null);
        $searchBefore->assertJsonPath(
            'results.0.street_view_url',
            'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=-6.3091111,107.3000833'
        );

        $file = UploadedFile::fake()->image('reklame.jpg', 640, 480);
        $uploadResponse = $this->postJson("/reklames/{$reklame->id}/photo", [
            'photo' => $file,
        ]);
        $uploadResponse->assertStatus(200);

        $reklame->refresh();
        $this->assertNotNull($reklame->photo_path);
        Storage::disk('public')->assertExists($reklame->photo_path);

        $searchAfter = $this->getJson('/reklames/search?koordinat=-6.3091111,%20107.3000833');
        $searchAfter->assertStatus(200);
        $this->assertNotNull($searchAfter->json('results.0.photo_url'));

        $storedPath = $reklame->photo_path;
        $deleteResponse = $this->deleteJson("/reklames/{$reklame->id}/photo");
        $deleteResponse->assertStatus(200);

        $reklame->refresh();
        $this->assertNull($reklame->photo_path);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_sheet_reklame_cannot_be_deleted_from_web_but_manual_can(): void
    {
        $sheetReklame = Reklame::query()->create([
            'source' => 'sheet',
            'external_key' => 'OL.SHEET.1',
            'owner_name' => 'SHEET OWNER',
            'size' => '3 x 1',
            'latitude' => -6.31000,
            'longitude' => 107.30000,
        ]);

        $this->deleteJson("/reklames/{$sheetReklame->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('reklames', ['id' => $sheetReklame->id]);
    }
}
