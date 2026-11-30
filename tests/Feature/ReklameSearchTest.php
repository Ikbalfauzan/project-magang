<?php

namespace Tests\Feature;

use Database\Seeders\ReklameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReklameSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_successfully(): void
    {
        $this->seed(ReklameSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('VISUAL DASHBOARD');
        $response->assertSee('Persegi 200m');
    }

    public function test_search_filters_within_200m_square_and_sorts_by_distance(): void
    {
        $this->seed(ReklameSeeder::class);

        $response = $this->getJson('/reklames/search?koordinat=-6.31030,%20107.29317');

        $response->assertStatus(200);
        $response->assertJsonPath('count', 5);

        $results = $response->json('results');
        $this->assertCount(5, $results);

        $owners = array_column($results, 'owner_name');
        $this->assertSame(['IQBAL', 'ANDI PRATAMA', 'ILHAM', 'BAYU', 'SITI RAHMA'], $owners);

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
        $response->assertJsonPath('count', 5);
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
                    'name' => 'Jl. Pattimura',
                    'display_name' => 'Jl. Pattimura, Kebayoran Baru, Jakarta Selatan',
                    'lat' => '-6.23640',
                    'lon' => '106.79965',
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
            'latitude' => -6.23670,
            'longitude' => 106.79950,
            'address' => 'Jl. Contoh No. 1',
        ]);

        $storeResponse->assertStatus(201);
        $id = $storeResponse->json('data.id');

        $this->assertDatabaseHas('reklames', [
            'id' => $id,
            'owner_name' => 'TEST PEMILIK',
        ]);

        $deleteResponse = $this->deleteJson("/reklames/{$id}");
        $deleteResponse->assertStatus(200);

        $this->assertDatabaseMissing('reklames', [
            'id' => $id,
        ]);
    }
}
