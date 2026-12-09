<?php

namespace App\Http\Controllers;

use App\Models\Reklame;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GoogleSheetReklameSync;
use App\Services\ReklameImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReklameController extends Controller
{
    private const SEARCH_RADIUS_METERS = 200.0;

    private const EARTH_RADIUS_METERS = 6371000.0;

    private const DEFAULT_LAT = -6.30911;

    private const DEFAULT_LNG = 107.30008;

    private const DEFAULT_PLACE_NAME = 'Pusat Kota Karawang (Area ROIS PRAMONO)';

    public function __construct(
        private readonly GoogleSheetReklameSync $sheetSync,
        private readonly ActivityLogger $logger,
        private readonly ReklameImportService $importService
    ) {}

    /**
     * Display the visual dashboard for billboard location search.
     */
    public function index(Request $request): View
    {
        $this->sheetSync->syncIfStale();

        $parsed = $this->parseCoordinates((string) $request->query('koordinat', ''));
        $lat = $parsed['lat'] ?? self::DEFAULT_LAT;
        $lng = $parsed['lng'] ?? self::DEFAULT_LNG;

        $searchResult = $this->findWithinCircle($lat, $lng, self::DEFAULT_PLACE_NAME);

        $pendingUsersCount = $request->user()?->isSuperAdmin()
            ? User::query()->where('status', User::STATUS_PENDING)->count()
            : 0;

        return view('reklames.dashboard', [
            'initialQuery' => self::DEFAULT_PLACE_NAME,
            'initialResult' => $searchResult,
            'totalDatabaseCount' => Reklame::query()->visible()->count(),
            'lastSyncedAt' => $this->sheetSync->lastSyncedAt(),
            'autoSyncMinutes' => (int) config('reklame.auto_sync_minutes', 5),
            'pendingUsersCount' => $pendingUsersCount,
        ]);
    }

    /**
     * Manually force-sync data from the Google Spreadsheet.
     */
    public function sync(Request $request): JsonResponse
    {
        try {
            $summary = $this->sheetSync->sync();

            $this->logger->log(
                'reklame_sync',
                "Sinkronisasi Google Sheet: {$summary['synced_count']} titik Konfirmasi dimuat",
                $request->user(),
                $request
            );

            return response()->json([
                'message' => "Sinkronisasi berhasil: {$summary['synced_count']} titik Konfirmasi dimuat.",
                'synced_count' => $summary['synced_count'],
                'total_database_count' => $summary['total_database_count'],
                'synced_at' => $summary['synced_at'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }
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
            ->visible()
            ->where(function ($q) use ($query): void {
                $q->where('owner_name', 'like', "%{$query}%")
                    ->orWhere('address', 'like', "%{$query}%")
                    ->orWhere('external_key', 'like', "%{$query}%");
            })
            ->limit(5)
            ->get();

        foreach ($localMatches as $item) {
            $coordLabel = sprintf('%.5f, %.5f', $item->latitude, $item->longitude);
            $parts = array_filter([
                $item->external_key,
                $item->size,
                $coordLabel,
                $item->address,
            ]);

            $suggestions[] = [
                'type' => 'reklame',
                'label' => $item->owner_name,
                'sublabel' => implode(' • ', $parts),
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
        $this->sheetSync->syncIfStale();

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
                $this->findWithinCircle($lat, $lng, $locationName !== '' ? $locationName : sprintf('%.5f, %.5f', $lat, $lng))
            );
        }

        $query = trim((string) ($request->query('q', '') ?: $request->query('koordinat', '')));
        if ($query === '') {
            return response()->json([
                'message' => 'Masukkan nama tempat, alamat, atau nama pemilik reklame.',
            ], 422);
        }

        $parsed = $this->parseCoordinates($query);
        if ($parsed !== null) {
            return response()->json(
                $this->findWithinCircle($parsed['lat'], $parsed['lng'], sprintf('%.5f, %.5f', $parsed['lat'], $parsed['lng']))
            );
        }

        $places = $this->geocodePlace($query, 1);
        if ($places !== []) {
            return response()->json(
                $this->findWithinCircle($places[0]['lat'], $places[0]['lng'], $places[0]['display_name'])
            );
        }

        $localMatch = Reklame::query()
            ->visible()
            ->where(function ($q) use ($query): void {
                $q->where('owner_name', 'like', "%{$query}%")
                    ->orWhere('address', 'like', "%{$query}%")
                    ->orWhere('external_key', 'like', "%{$query}%");
            })
            ->first();

        if ($localMatch !== null) {
            $label = "{$localMatch->owner_name}" . ($localMatch->address ? " ({$localMatch->address})" : '');

            return response()->json(
                $this->findWithinCircle($localMatch->latitude, $localMatch->longitude, $label)
            );
        }

        return response()->json([
            'message' => "Lokasi atau nama \"{$query}\" tidak ditemukan. Coba nama tempat yang lebih spesifik (misal: Karawang Barat).",
        ], 404);
    }

    /**
     * Store a new billboard location manually.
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
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('reklames', 'public');
        }

        unset($validated['photo']);

        $reklame = Reklame::query()->create([
            ...$validated,
            'source' => 'manual',
            'photo_path' => $photoPath,
        ]);

        $this->logger->log(
            'reklame_create',
            "Menambah data reklame milik {$reklame->owner_name} ({$reklame->latitude}, {$reklame->longitude})",
            $request->user(),
            $request
        );

        return response()->json([
            'message' => 'Data reklame berhasil ditambahkan.',
            'data' => $reklame,
        ], 201);
    }

    /**
     * Upload or replace a billboard photo.
     */
    public function uploadPhoto(Request $request, Reklame $reklame): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'max:5120'],
        ]);

        $this->deleteLocalPhotoFile($reklame->photo_path);

        $path = $request->file('photo')->store('reklames', 'public');
        $reklame->update(['photo_path' => $path]);

        $this->logger->log(
            'reklame_photo_upload',
            "Mengunggah foto reklame milik {$reklame->owner_name}",
            $request->user(),
            $request
        );

        return response()->json([
            'message' => 'Foto reklame berhasil diunggah.',
            'photo_url' => $reklame->resolvePhotoUrl(),
        ]);
    }

    /**
     * Remove a billboard photo.
     */
    public function deletePhoto(Request $request, Reklame $reklame): JsonResponse
    {
        $this->deleteLocalPhotoFile($reklame->photo_path);
        $reklame->update(['photo_path' => null]);

        $this->logger->log(
            'reklame_photo_delete',
            "Menghapus foto reklame milik {$reklame->owner_name}",
            $request->user(),
            $request
        );

        return response()->json([
            'message' => 'Foto reklame berhasil dihapus.',
        ]);
    }

    /**
     * Delete a billboard location.
     * Sheet-sourced items are archived (is_hidden = true) so auto-sync does not re-add them,
     * while manually-added items are removed permanently from the database.
     */
    public function destroy(Request $request, Reklame $reklame): JsonResponse
    {
        $ownerName = $reklame->owner_name;
        $lat = $reklame->latitude;
        $lng = $reklame->longitude;
        $resi = $reklame->external_key ? " ({$reklame->external_key})" : '';

        if ($reklame->source === 'sheet') {
            $reklame->update([
                'is_hidden' => true,
                'hidden_at' => now(),
                'hidden_by' => $request->user()?->id,
            ]);

            $this->logger->log(
                'reklame_delete',
                "Menghapus data reklame Sheet milik {$ownerName}{$resi} ({$lat}, {$lng})",
                $request->user(),
                $request
            );

            return response()->json([
                'message' => 'Data reklame berhasil dihapus dari dashboard.',
            ]);
        }

        $this->deleteLocalPhotoFile($reklame->photo_path);
        $reklame->delete();

        $this->logger->log(
            'reklame_delete',
            "Menghapus data reklame manual milik {$ownerName} ({$lat}, {$lng})",
            $request->user(),
            $request
        );

        return response()->json([
            'message' => 'Data reklame berhasil dihapus.',
        ]);
    }

    /**
     * Preview columns and sample rows from a Google Sheet URL or uploaded CSV/XLSX file.
     */
    public function previewImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sheet_url' => ['nullable', 'string', 'max:2000', 'required_without:file'],
            'file' => ['nullable', 'file', 'mimes:csv,txt,xlsx', 'max:10240', 'required_without:sheet_url'],
        ], [
            'sheet_url.required_without' => 'Masukkan link Google Sheet atau pilih file CSV/Excel terlebih dahulu.',
            'file.required_without' => 'Pilih file CSV/Excel atau masukkan link Google Sheet terlebih dahulu.',
            'file.mimes' => 'Format file harus berupa .csv atau .xlsx.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        try {
            if ($request->hasFile('file')) {
                $rows = $this->importService->loadRowsFromFile($request->file('file'));
            } else {
                $rows = $this->importService->loadRowsFromUrl((string) ($validated['sheet_url'] ?? ''));
            }

            $inspected = $this->importService->inspectRows($rows);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Gagal membaca data dari sumber yang diberikan.',
            ], 422);
        }

        if ($inspected['data_rows'] === []) {
            return response()->json([
                'message' => 'Tidak ada baris data yang ditemukan setelah header.',
            ], 422);
        }

        $userId = (int) ($request->user()?->id ?? 0);
        $importToken = (string) Str::uuid();
        Cache::put(
            "reklame_import_{$userId}_{$importToken}",
            $inspected['data_rows'],
            now()->addMinutes(20)
        );

        return response()->json([
            'import_token' => $importToken,
            'headers' => $inspected['headers'],
            'auto_mapping' => $inspected['auto_mapping'],
            'sample_rows' => $inspected['sample_rows'],
            'total_rows' => count($inspected['data_rows']),
        ]);
    }

    /**
     * Import previewed rows into the database using the user's column mapping.
     */
    public function storeImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'import_token' => ['required', 'string', 'max:100'],
            'owner_col' => ['required', 'integer', 'min:0'],
            'coord_mode' => ['required', 'string', 'in:single,split'],
            'coord_col' => ['nullable', 'integer', 'min:0', 'required_if:coord_mode,single'],
            'lat_col' => ['nullable', 'integer', 'min:0', 'required_if:coord_mode,split'],
            'lng_col' => ['nullable', 'integer', 'min:0', 'required_if:coord_mode,split'],
            'size_col' => ['nullable', 'integer', 'min:0'],
            'address_col' => ['nullable', 'integer', 'min:0'],
            'resi_col' => ['nullable', 'integer', 'min:0'],
            'status_col' => ['nullable', 'integer', 'min:0'],
            'status_filter' => ['nullable', 'string', 'max:100'],
        ], [
            'owner_col.required' => 'Kolom Nama Pemohon / Pemilik wajib dipilih.',
            'coord_col.required_if' => 'Kolom Koordinat wajib dipilih.',
            'lat_col.required_if' => 'Kolom Latitude wajib dipilih.',
            'lng_col.required_if' => 'Kolom Longitude wajib dipilih.',
        ]);

        $userId = (int) ($request->user()?->id ?? 0);
        $cacheKey = "reklame_import_{$userId}_{$validated['import_token']}";
        $dataRows = Cache::get($cacheKey);

        if (! is_array($dataRows) || $dataRows === []) {
            return response()->json([
                'message' => 'Sesi pratinjau import sudah kedaluwarsa. Silakan muat ulang file atau link Google Sheet.',
            ], 422);
        }

        $result = $this->importService->importRows($dataRows, [
            'owner_col' => (int) $validated['owner_col'],
            'size_col' => isset($validated['size_col']) ? (int) $validated['size_col'] : null,
            'coord_mode' => (string) $validated['coord_mode'],
            'coord_col' => isset($validated['coord_col']) ? (int) $validated['coord_col'] : null,
            'lat_col' => isset($validated['lat_col']) ? (int) $validated['lat_col'] : null,
            'lng_col' => isset($validated['lng_col']) ? (int) $validated['lng_col'] : null,
            'address_col' => isset($validated['address_col']) ? (int) $validated['address_col'] : null,
            'resi_col' => isset($validated['resi_col']) ? (int) $validated['resi_col'] : null,
            'status_col' => isset($validated['status_col']) ? (int) $validated['status_col'] : null,
            'status_filter' => isset($validated['status_filter']) && trim((string) $validated['status_filter']) !== ''
                ? trim((string) $validated['status_filter'])
                : null,
        ]);

        Cache::forget($cacheKey);

        $this->logger->log(
            'reklame_import',
            "Mengimpor {$result['imported_count']} titik reklame (dilewati {$result['skipped_count']} baris)",
            $request->user(),
            $request
        );

        return response()->json([
            'message' => "Berhasil mengimpor {$result['imported_count']} titik reklame ({$result['skipped_count']} baris dilewati).",
            'imported_count' => $result['imported_count'],
            'skipped_count' => $result['skipped_count'],
            'total_database_count' => $result['total_database_count'],
        ]);
    }

    private function deleteLocalPhotoFile(?string $photoPath): void
    {
        if (! is_string($photoPath) || trim($photoPath) === '') {
            return;
        }

        if (str_starts_with($photoPath, 'http://') || str_starts_with($photoPath, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($photoPath);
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
     * Find all billboards inside a circle (radius 200m / diameter 400m) centered at ($lat, $lng),
     * sorted by distance ascending (closest to farthest).
     *
     * @return array{
     *     location_name: string,
     *     center: array{lat: float, lng: float},
     *     radius_m: float,
     *     diameter_m: float,
     *     area_label: string,
     *     count: int,
     *     total_database_count: int,
     *     last_synced_at: string|null,
     *     results: list<array<string, mixed>>,
     *     outside_points: list<array<string, mixed>>
     * }
     */
    private function findWithinCircle(float $lat, float $lng, string $locationName = ''): array
    {
        $allReklames = Reklame::query()->visible()->get();

        $inside = [];
        $outside = [];

        foreach ($allReklames as $reklame) {
            $distance = $this->haversineMeters($lat, $lng, $reklame->latitude, $reklame->longitude);
            $isInsideCircle = $distance <= self::SEARCH_RADIUS_METERS;

            $formatted = [
                'id' => $reklame->id,
                'source' => $reklame->source ?? 'manual',
                'external_key' => $reklame->external_key,
                'owner_name' => $reklame->owner_name,
                'size' => $reklame->size,
                'latitude' => $reklame->latitude,
                'longitude' => $reklame->longitude,
                'coordinate_text' => sprintf('%.6f, %.6f', $reklame->latitude, $reklame->longitude),
                'address' => $reklame->address,
                'notes' => $reklame->notes,
                'photo_url' => $reklame->resolvePhotoUrl(),
                'street_view_url' => "https://www.google.com/maps/@?api=1&map_action=pano&viewpoint={$reklame->latitude},{$reklame->longitude}",
                'google_maps_url' => "https://www.google.com/maps?q={$reklame->latitude},{$reklame->longitude}",
                'distance_m' => round($distance, 1),
                'distance_label' => '± ' . (int) round($distance) . ' m',
            ];

            if ($isInsideCircle) {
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
            'radius_m' => self::SEARCH_RADIUS_METERS,
            'diameter_m' => self::SEARCH_RADIUS_METERS * 2,
            'area_label' => 'Lingkaran Radius 200m',
            'count' => count($inside),
            'total_database_count' => $allReklames->count(),
            'last_synced_at' => $this->sheetSync->lastSyncedAt(),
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
