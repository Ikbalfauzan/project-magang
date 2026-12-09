<?php

namespace App\Services;

use App\Models\Reklame;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class GoogleSheetReklameSync
{
    public const CACHE_COOLDOWN_KEY = 'reklame_sheet_sync_cooldown';

    public const CACHE_LAST_SYNC_KEY = 'reklame_sheet_last_synced_at';

    /**
     * Automatically sync from Google Sheet if the cooldown period has expired.
     */
    public function syncIfStale(): void
    {
        if (Cache::has(self::CACHE_COOLDOWN_KEY)) {
            return;
        }

        try {
            $this->sync();
        } catch (\Throwable) {
            // Keep existing DB records if Google Sheet is temporarily unreachable; retry after 60s.
            Cache::put(self::CACHE_COOLDOWN_KEY, true, now()->addSeconds(60));
        }
    }

    /**
     * Fetch the latest CSV from Google Sheets and sync confirmed rows into the database.
     *
     * @return array{synced_count: int, total_database_count: int, synced_at: string}
     */
    public function sync(): array
    {
        $url = (string) config('reklame.sheet_csv_url');
        $response = Http::timeout(15)->get($url);

        if (! $response->successful()) {
            throw new \RuntimeException('Gagal mengambil data dari Google Spreadsheet (HTTP ' . $response->status() . ').');
        }

        $rows = $this->parseCsv($response->body());
        $parsedItems = $this->extractConfirmedItems($rows);

        $syncedKeys = [];

        DB::transaction(function () use ($parsedItems, &$syncedKeys): void {
            // Remove legacy dummy rows if still present
            Reklame::query()
                ->where('source', 'manual')
                ->where(function ($q): void {
                    $q->where('address', 'like', '%(Data Dummy)%')
                        ->orWhere('address', 'like', '%(Luar Area 200m)%');
                })
                ->delete();

            foreach ($parsedItems as $item) {
                $syncedKeys[] = $item['external_key'];

                $existing = Reklame::query()->where('external_key', $item['external_key'])->first();
                $photoPath = $item['photo_url'] ?? $existing?->photo_path;

                Reklame::query()->updateOrCreate(
                    ['external_key' => $item['external_key']],
                    [
                        'source' => 'sheet',
                        'owner_name' => $item['owner_name'],
                        'size' => $item['size'],
                        'latitude' => $item['latitude'],
                        'longitude' => $item['longitude'],
                        'address' => null,
                        'notes' => null,
                        'photo_path' => $photoPath,
                    ]
                );
            }

            Reklame::query()
                ->where('source', 'sheet')
                ->when($syncedKeys !== [], fn ($q) => $q->whereNotIn('external_key', $syncedKeys))
                ->when($syncedKeys === [], fn ($q) => $q)
                ->delete();
        });

        $syncedAt = Carbon::now('Asia/Jakarta')->format('d/m/Y H:i');
        $minutes = max(1, (int) config('reklame.auto_sync_minutes', 5));

        Cache::put(self::CACHE_LAST_SYNC_KEY, $syncedAt, now()->addDays(7));
        Cache::put(self::CACHE_COOLDOWN_KEY, true, now()->addMinutes($minutes));

        return [
            'synced_count' => count($parsedItems),
            'total_database_count' => Reklame::query()->visible()->count(),
            'synced_at' => $syncedAt,
        ];
    }

    /**
     * Get the last synced timestamp label, if available.
     */
    public function lastSyncedAt(): ?string
    {
        $val = Cache::get(self::CACHE_LAST_SYNC_KEY);

        return is_string($val) ? $val : null;
    }

    /**
     * Parse raw CSV string into an array of rows.
     *
     * @return list<list<string>>
     */
    private function parseCsv(string $csvContent): array
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return [];
        }

        fwrite($stream, $csvContent);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream)) !== false) {
            $rows[] = array_map(static fn (?string $cell): string => trim((string) $cell), $row);
        }

        fclose($stream);

        return $rows;
    }

    /**
     * Extract confirmed billboard rows with valid coordinates from CSV rows.
     *
     * @param  list<list<string>>  $rows
     * @return list<array{external_key: string, owner_name: string, size: string, latitude: float, longitude: float, photo_url: ?string}>
     */
    private function extractConfirmedItems(array $rows): array
    {
        $headerIndex = null;
        $colMap = [];

        foreach ($rows as $idx => $row) {
            $normalized = array_map(static fn (string $v): string => strtolower(trim($v)), $row);
            if (in_array('nomor resi', $normalized, true) && in_array('status', $normalized, true)) {
                $headerIndex = $idx;
                foreach ($normalized as $colIdx => $colName) {
                    $colMap[$colName] = $colIdx;
                }
                break;
            }
        }

        if ($headerIndex === null) {
            return [];
        }

        $resiCol = $colMap['nomor resi'] ?? 1;
        $ownerCol = $colMap['nama pemohon / perusahaan'] ?? 3;
        $sizeCol = $colMap['ukuran / spesifikasi'] ?? 6;
        $statusCol = $colMap['status'] ?? 10;
        $notesCol = $colMap['catatan / keterangan tambahan'] ?? 11;
        $coordCol = $colMap['titik koordinat'] ?? 12;
        $photoCol = $colMap['foto'] ?? $colMap['link foto'] ?? $colMap['gambar'] ?? null;

        $items = [];
        $seenKeys = [];

        for ($i = $headerIndex + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $status = strtolower(trim($row[$statusCol] ?? ''));
            if ($status !== 'konfirmasi') {
                continue;
            }

            $coord = $this->extractCoordinates($row[$coordCol] ?? '')
                ?? $this->extractCoordinates($row[$notesCol] ?? '');

            if ($coord === null) {
                continue;
            }

            $ownerName = trim($row[$ownerCol] ?? '');
            if ($ownerName === '') {
                continue;
            }

            $size = trim($row[$sizeCol] ?? '');
            if ($size === '') {
                $size = '-';
            }

            $resi = trim($row[$resiCol] ?? '');
            $baseKey = $resi !== '' ? $resi : 'row-' . ($i + 1) . '-' . substr(md5($ownerName . $coord['lat'] . $coord['lng']), 0, 8);
            $key = $baseKey;
            $suffix = 2;
            while (isset($seenKeys[$key])) {
                $key = $baseKey . '#' . $suffix;
                $suffix++;
            }
            $seenKeys[$key] = true;

            $photoUrl = null;
            if ($photoCol !== null) {
                $rawPhoto = trim($row[$photoCol] ?? '');
                if (str_starts_with($rawPhoto, 'http://') || str_starts_with($rawPhoto, 'https://')) {
                    $photoUrl = $rawPhoto;
                }
            }

            $items[] = [
                'external_key' => $key,
                'owner_name' => $ownerName,
                'size' => $size,
                'latitude' => $coord['lat'],
                'longitude' => $coord['lng'],
                'photo_url' => $photoUrl,
            ];
        }

        return $items;
    }

    /**
     * Extract decimal coordinates from either DMS format or decimal format inside cell text.
     *
     * @return array{lat: float, lng: float}|null
     */
    public function extractCoordinates(string $text): ?array
    {
        $cleaned = trim($text);
        if ($cleaned === '') {
            return null;
        }

        // 1. Try DMS format: e.g. 6°24'32.8"S 107°28'32.0"E
        $dmsPattern = '/(\d{1,2})\s*°\s*(\d{1,2})\s*[\'′]\s*(\d{1,2}(?:[.,]\d+)?)\s*["″]?\s*([NS])\s*[,;\s]+\s*(\d{1,3})\s*°\s*(\d{1,2})\s*[\'′]\s*(\d{1,2}(?:[.,]\d+)?)\s*["″]?\s*([EW])/iu';
        if (preg_match($dmsPattern, $cleaned, $m) === 1) {
            $lat = (float) $m[1] + ((float) $m[2] / 60.0) + ((float) str_replace(',', '.', $m[3]) / 3600.0);
            if (strtoupper($m[4]) === 'S') {
                $lat = -$lat;
            }

            $lng = (float) $m[5] + ((float) $m[6] / 60.0) + ((float) str_replace(',', '.', $m[7]) / 3600.0);
            if (strtoupper($m[8]) === 'W') {
                $lng = -$lng;
            }

            if ($this->isValidCoordinate($lat, $lng)) {
                return [
                    'lat' => round($lat, 7),
                    'lng' => round($lng, 7),
                ];
            }
        }

        // 2. Try decimal format: require at least 3 decimal digits to avoid matching receipt numbers
        if (preg_match('/(-\s*\d{1,2}\.\d{3,})\s*,\s*(-?\s*\d{2,3}\.\d{3,})/', $cleaned, $m) === 1) {
            $lat = (float) preg_replace('/\s+/', '', $m[1]);
            $lng = (float) preg_replace('/\s+/', '', $m[2]);

            if ($this->isValidCoordinate($lat, $lng)) {
                return [
                    'lat' => round($lat, 7),
                    'lng' => round($lng, 7),
                ];
            }
        }

        return null;
    }

    private function isValidCoordinate(float $lat, float $lng): bool
    {
        return $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0 && ($lat !== 0.0 || $lng !== 0.0);
    }
}

