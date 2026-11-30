<?php

namespace App\Http\Controllers;

use App\Models\Reklame;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class ReklameController extends Controller
{
    private const HALF_SQUARE_METERS = 100.0;

    private const EARTH_RADIUS_METERS = 6371000.0;

    private const DEFAULT_LAT = -6.31030;

    private const DEFAULT_LNG = 107.29317;

    private const DEFAULT_PLACE_NAME = 'Alun-Alun Karawang, Karawang Barat, Jawa Barat';

    /**
     * Display the visual dashboard for billboard location search.
     */
    public function index(Request $request): View
    {
        $parsed = $this->parseCoordinates((string) $request->query('koordinat', ''));
        $lat = $parsed['lat'] ?? self::DEFAULT_LAT;
        $lng = $parsed['lng'] ?? self::DEFAULT_LNG;

        $searchResult = $this->findWithinSquare($lat, $lng, self::DEFAULT_PLACE_NAME);

        return view('reklames.dashboard', [
            'initialQuery' => self::DEFAULT_PLACE_NAME,
            'initialResult' => $searchResult,
            'totalDatabaseCount' => Reklame::query()->count(),
        ]);
    }

    /**
     * Suggest matching places (Nominatim) and local billboards by name/address.
     */
    public function suggest(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json(['suggestions' => []]);
        }

        $suggestions = [];

        $localMatches = Reklame::query()
            ->where('owner_name', 'like', "%{$query}%")
            ->orWhere('address', 'like', "%{$query}%")
            ->limit(4)
            ->get();

        foreach ($localMatches as $item) {
            $suggestions[] = [
                'type' => 'reklame',
                'label' => $item->owner_name,
                'sublabel' => $item->address ?: $item->size,
                'lat' => $item->latitude,
                'lng' => $item->longitude,
            ];
        }

        foreach ($this->geocodePlace($query, 5) as $place) {
            $suggestions[] = [
                'type' => 'place',
                'label' => $place['name'],
                'sublabel' => $place['display_name'],
                'lat' => $place['lat'],
                'lng' => $place['lng'],
            ];
        }

        return response()->json(['suggestions' => $suggestions]);
    }

    /**
     * Search billboards within a 200m x 200m square around a place name, owner name, or coordinate.
     */
    public function search(Request $request): JsonResponse
    {
        $latParam = $request->query('lat');
        $lngParam = $request->query('lng');
        $locationName = trim((string) $request->query('location_name', ''));

        if ($latParam !== null && $lngParam !== null && is_numeric($latParam) && is_numeric($lngParam)) {
            $lat = (float) $latParam;
            $lng = (float) $lngParam;

            if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
                return response()->json(['message' => 'Koordinat di luar jangkauan yang valid.'], 422);
            }

            return response()->json(
                $this->findWithinSquare($lat, $lng, $locationName !== '' ? $locationName : sprintf('%.5f, %.5f', $lat, $lng))
            );
        }

        $query = trim((string) ($request->query('q', '') ?: $request->query('koordinat', '')));
        if ($query === '') {
            return response()->json([
                'message' => 'Masukkan nama tempat, alamat, atau nama pemilik reklame.',
            ], 422);
        }

        // 1. If user still enters coordinates directly (e.g. "-6.23670, 106.79950")
        $parsed = $this->parseCoordinates($query);
        if ($parsed !== null) {
            return response()->json(
                $this->findWithinSquare($parsed['lat'], $parsed['lng'], sprintf('%.5f, %.5f', $parsed['lat'], $parsed['lng']))
            );
        }

        // 2. Try geocoding place name via OpenStreetMap Nominatim
        $places = $this->geocodePlace($query, 1);
        if ($places !== []) {
            return response()->json(
                $this->findWithinSquare($places[0]['lat'], $places[0]['lng'], $places[0]['display_name'])
            );
        }

        // 3. Fallback: match local owner_name or address in database
        $localMatch = Reklame::query()
            ->where('owner_name', 'like', "%{$query}%")
            ->orWhere('address', 'like', "%{$query}%")
            ->first();

        if ($localMatch !== null) {
            $label = "{$localMatch->owner_name}" . ($localMatch->address ? " ({$localMatch->address})" : '');

            return response()->json(
                $this->findWithinSquare($localMatch->latitude, $localMatch->longitude, $label)
            );
        }

        return response()->json([
            'message' => "Lokasi atau nama \"{$query}\" tidak ditemukan. Coba nama tempat yang lebih spesifik (misal: Blok M Jakarta).",
        ], 404);
    }

    /**
     * Store a new billboard location.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'owner_name' => ['required', 'string', 'max:150'],
            'size' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $reklame = Reklame::query()->create($validated);

        return response()->json([
            'message' => 'Data reklame berhasil ditambahkan.',
            'data' => $reklame,
        ], 201);
    }

    /**
     * Delete a billboard location.
     */
    public function destroy(Reklame $reklame): JsonResponse
    {
        $reklame->delete();

        return response()->json([
            'message' => 'Data reklame berhasil dihapus.',
        ]);
    }

    /**
     * Geocode a place name using OpenStreetMap Nominatim.
     *
     * @return list<array{name: string, display_name: string, lat: float, lng: float}>
     */
    private function geocodePlace(string $query, int $limit = 5): array
    {
        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'User-Agent' => 'MagangPUPR-ReklameDashboard/1.0',
                    'Accept-Language' => 'id,en',
                ])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'countrycodes' => 'id',
                    'limit' => $limit,
                ]);

            if (! $response->successful()) {
                return [];
            }

            $items = $response->json();
            if (! is_array($items)) {
                return [];
            }

            $results = [];
            foreach ($items as $item) {
                if (! isset($item['lat'], $item['lon'], $item['display_name'])) {
                    continue;
                }

                $displayName = (string) $item['display_name'];
                $shortName = trim((string) ($item['name'] ?? ''));
                if ($shortName === '') {
                    $shortName = explode(',', $displayName)[0];
                }

                $results[] = [
                    'name' => $shortName,
                    'display_name' => $displayName,
                    'lat' => (float) $item['lat'],
                    'lng' => (float) $item['lon'],
                ];
            }

            return $results;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Parse "lat, lng" string into float coordinates.
     *
     * @return array{lat: float, lng: float}|null
     */
    private function parseCoordinates(string $input): ?array
    {
        $cleaned = trim($input);
        if ($cleaned === '') {
            return null;
        }

        $parts = preg_split('/\s*,\s*/', $cleaned);
        if (! is_array($parts) || count($parts) !== 2) {
            return null;
        }

        if (! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
            return null;
        }

        $lat = (float) $parts[0];
        $lng = (float) $parts[1];

        if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            return null;
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
        ];
    }

    /**
     * Find all billboards inside a 200m x 200m square centered at ($lat, $lng),
     * sorted by distance ascending (closest to farthest).
     *
     * @return array{
     *     location_name: string,
     *     center: array{lat: float, lng: float},
     *     bounds: array{min_lat: float, max_lat: float, min_lng: float, max_lng: float},
     *     area_label: string,
     *     count: int,
     *     results: list<array<string, mixed>>,
     *     outside_points: list<array<string, mixed>>
     * }
     */
    private function findWithinSquare(float $lat, float $lng, string $locationName = ''): array
    {
        $deltaLat = rad2deg(self::HALF_SQUARE_METERS / self::EARTH_RADIUS_METERS);
        $cosLat = max(0.0001, abs(cos(deg2rad($lat))));
        $deltaLng = rad2deg(self::HALF_SQUARE_METERS / (self::EARTH_RADIUS_METERS * $cosLat));

        $minLat = $lat - $deltaLat;
        $maxLat = $lat + $deltaLat;
        $minLng = $lng - $deltaLng;
        $maxLng = $lng + $deltaLng;

        $allReklames = Reklame::query()->get();

        $inside = [];
        $outside = [];

        foreach ($allReklames as $reklame) {
            $isInsideSquare = $reklame->latitude >= $minLat
                && $reklame->latitude <= $maxLat
                && $reklame->longitude >= $minLng
                && $reklame->longitude <= $maxLng;

            $distance = $this->haversineMeters($lat, $lng, $reklame->latitude, $reklame->longitude);

            $formatted = [
                'id' => $reklame->id,
                'owner_name' => $reklame->owner_name,
                'size' => $reklame->size,
                'latitude' => $reklame->latitude,
                'longitude' => $reklame->longitude,
                'coordinate_text' => sprintf('%.5f, %.5f', $reklame->latitude, $reklame->longitude),
                'address' => $reklame->address,
                'notes' => $reklame->notes,
                'distance_m' => round($distance, 1),
                'distance_label' => '± ' . (int) round($distance) . ' m',
            ];

            if ($isInsideSquare) {
                $inside[] = $formatted;
            } else {
                $outside[] = $formatted;
            }
        }

        usort($inside, static fn (array $a, array $b): int => $a['distance_m'] <=> $b['distance_m']);
        usort($outside, static fn (array $a, array $b): int => $a['distance_m'] <=> $b['distance_m']);

        return [
            'location_name' => $locationName !== '' ? $locationName : sprintf('%.5f, %.5f', $lat, $lng),
            'center' => [
                'lat' => $lat,
                'lng' => $lng,
            ],
            'bounds' => [
                'min_lat' => $minLat,
                'max_lat' => $maxLat,
                'min_lng' => $minLng,
                'max_lng' => $maxLng,
            ],
            'area_label' => 'Persegi 200m × 200m',
            'count' => count($inside),
            'results' => $inside,
            'outside_points' => $outside,
        ];
    }

    /**
     * Calculate Haversine distance in meters between two coordinates.
     */
    private function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLng / 2) ** 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_METERS * $c;
    }
}
