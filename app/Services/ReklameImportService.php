<?php

namespace App\Services;

use App\Models\Reklame;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ReklameImportService
{
    public function __construct(private readonly GoogleSheetReklameSync $sheetSync) {}

    /**
     * Convert any Google Sheets link into a CSV export URL.
     */
    public function normalizeGoogleSheetCsvUrl(string $rawUrl): ?string
    {
        $url = trim($rawUrl);
        if ($url === '' || ! str_starts_with($url, 'http')) {
            return null;
        }

        if (str_contains($url, 'export?format=csv') || str_contains($url, 'output=csv')) {
            return $url;
        }

        if (preg_match('#docs\.google\.com/spreadsheets/d/([a-zA-Z0-9_-]+)#', $url, $idMatch) === 1) {
            $spreadsheetId = $idMatch[1];
            $gid = '0';
            if (preg_match('/[?&#]gid=([0-9]+)/', $url, $gidMatch) === 1) {
                $gid = $gidMatch[1];
            }

            return "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/export?format=csv&gid={$gid}";
        }

        return null;
    }

    /**
     * Fetch and parse rows from a Google Sheets URL.
     *
     * @return list<list<string>>
     */
    public function loadRowsFromUrl(string $rawUrl): array
    {
        $csvUrl = $this->normalizeGoogleSheetCsvUrl($rawUrl);
        if ($csvUrl === null) {
            throw new \InvalidArgumentException('Link Google Sheet tidak valid. Pastikan link berasal dari docs.google.com/spreadsheets.');
        }

        $response = Http::timeout(15)->get($csvUrl);
        if (! $response->successful()) {
            throw new \RuntimeException('Gagal mengambil Google Sheet (pastikan akses link diset "Siapa saja yang memiliki link dapat melihat").');
        }

        $body = $response->body();
        if (str_contains(strtolower(substr($body, 0, 300)), '<!doctype html') || str_contains(strtolower(substr($body, 0, 300)), '<html')) {
            throw new \RuntimeException('Google Sheet bersifat privat atau belum dibagikan publik. Ubah aksesnya menjadi "Anyone with the link" atau download sebagai CSV/Excel lalu upload.');
        }

        return $this->parseCsvString($body);
    }

    /**
     * Parse rows from an uploaded CSV or XLSX file.
     *
     * @return list<list<string>>
     */
    public function loadRowsFromFile(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'xlsx') {
            return $this->parseXlsxFile($file->getRealPath() ?: $file->getPathname());
        }

        $content = file_get_contents($file->getRealPath() ?: $file->getPathname());
        if ($content === false) {
            throw new \RuntimeException('Gagal membaca file yang diunggah.');
        }

        return $this->parseCsvString($content);
    }

    /**
     * Detect the header row, normalize columns, and suggest automatic column mapping.
     *
     * @param  list<list<string>>  $rows
     * @return array{
     *     headers: list<array{index: int, name: string}>,
     *     data_rows: list<list<string>>,
     *     auto_mapping: array<string, int|null>,
     *     sample_rows: list<list<string>>
     * }
     */
    public function inspectRows(array $rows): array
    {
        if ($rows === []) {
            throw new \RuntimeException('File atau Google Sheet kosong.');
        }

        $headerIdx = 0;
        $bestScore = -1;
        $scanLimit = min(15, count($rows));

        for ($i = 0; $i < $scanLimit; $i++) {
            $row = $rows[$i];
            $nonEmpty = count(array_filter($row, static fn (string $v): bool => trim($v) !== ''));
            if ($nonEmpty < 2) {
                continue;
            }

            $joined = strtolower(implode(' ', $row));
            $keywordHits = 0;
            foreach (['nama', 'pemohon', 'pemilik', 'ukuran', 'spesifikasi', 'koordinat', 'lat', 'lon', 'lng', 'alamat', 'lokasi', 'resi', 'status'] as $kw) {
                if (str_contains($joined, $kw)) {
                    $keywordHits++;
                }
            }

            $score = ($keywordHits * 10) + $nonEmpty;
            if ($score > $bestScore) {
                $bestScore = $score;
                $headerIdx = $i;
            }
        }

        $rawHeaders = $rows[$headerIdx] ?? [];
        $maxCols = count($rawHeaders);
        for ($i = $headerIdx + 1; $i < count($rows); $i++) {
            $maxCols = max($maxCols, count($rows[$i]));
        }

        $headers = [];
        for ($col = 0; $col < $maxCols; $col++) {
            $label = trim((string) ($rawHeaders[$col] ?? ''));
            $headers[] = [
                'index' => $col,
                'name' => $label !== '' ? $label : 'Kolom ' . ($col + 1),
            ];
        }

        $dataRows = [];
        for ($i = $headerIdx + 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $hasContent = false;
            foreach ($r as $cell) {
                if (trim((string) $cell) !== '') {
                    $hasContent = true;
                    break;
                }
            }
            if ($hasContent) {
                $dataRows[] = array_pad($r, $maxCols, '');
            }
        }

        return [
            'headers' => $headers,
            'data_rows' => $dataRows,
            'auto_mapping' => $this->guessColumnMapping($headers),
            'sample_rows' => array_slice($dataRows, 0, 5),
        ];
    }

    /**
     * Import mapped rows into the database.
     *
     * @param  list<list<string>>  $dataRows
     * @param  array{
     *     owner_col: int,
     *     size_col: ?int,
     *     coord_mode: string,
     *     coord_col: ?int,
     *     lat_col: ?int,
     *     lng_col: ?int,
     *     address_col: ?int,
     *     resi_col: ?int,
     *     status_col: ?int,
     *     status_filter: ?string
     * }  $mapping
     * @return array{imported_count: int, skipped_count: int, total_database_count: int}
     */
    public function importRows(array $dataRows, array $mapping): array
    {
        $imported = 0;
        $skipped = 0;

        $statusFilter = strtolower(trim((string) ($mapping['status_filter'] ?? '')));

        DB::transaction(function () use ($dataRows, $mapping, $statusFilter, &$imported, &$skipped): void {
            foreach ($dataRows as $row) {
                if ($mapping['status_col'] !== null && $statusFilter !== '') {
                    $rowStatus = strtolower(trim((string) ($row[$mapping['status_col']] ?? '')));
                    if ($rowStatus !== $statusFilter) {
                        $skipped++;
                        continue;
                    }
                }

                $ownerName = trim((string) ($row[$mapping['owner_col']] ?? ''));
                if ($ownerName === '') {
                    $skipped++;
                    continue;
                }

                $coord = $this->extractRowCoordinates($row, $mapping);
                if ($coord === null) {
                    $skipped++;
                    continue;
                }

                $size = $mapping['size_col'] !== null
                    ? trim((string) ($row[$mapping['size_col']] ?? ''))
                    : '';
                if ($size === '') {
                    $size = '-';
                }

                $address = $mapping['address_col'] !== null
                    ? trim((string) ($row[$mapping['address_col']] ?? ''))
                    : '';

                $resi = $mapping['resi_col'] !== null
                    ? trim((string) ($row[$mapping['resi_col']] ?? ''))
                    : '';

                if ($resi !== '') {
                    Reklame::query()->updateOrCreate(
                        ['external_key' => $resi],
                        [
                            'source' => 'import',
                            'owner_name' => $ownerName,
                            'size' => $size,
                            'latitude' => $coord['lat'],
                            'longitude' => $coord['lng'],
                            'address' => $address !== '' ? $address : null,
                        ]
                    );
                } else {
                    Reklame::query()->create([
                        'source' => 'import',
                        'owner_name' => $ownerName,
                        'size' => $size,
                        'latitude' => $coord['lat'],
                        'longitude' => $coord['lng'],
                        'address' => $address !== '' ? $address : null,
                    ]);
                }

                $imported++;
            }
        });

        return [
            'imported_count' => $imported,
            'skipped_count' => $skipped,
            'total_database_count' => Reklame::query()->visible()->count(),
        ];
    }

    /**
     * @param  list<string>  $row
     * @param  array<string, mixed>  $mapping
     * @return array{lat: float, lng: float}|null
     */
    private function extractRowCoordinates(array $row, array $mapping): ?array
    {
        if (($mapping['coord_mode'] ?? 'single') === 'split') {
            $rawLat = trim((string) ($row[$mapping['lat_col']] ?? ''));
            $rawLng = trim((string) ($row[$mapping['lng_col']] ?? ''));
            if ($rawLat === '' || $rawLng === '') {
                return null;
            }

            return $this->sheetSync->extractCoordinates("{$rawLat}, {$rawLng}");
        }

        $rawCoord = trim((string) ($row[$mapping['coord_col']] ?? ''));
        if ($rawCoord === '') {
            return null;
        }

        return $this->sheetSync->extractCoordinates($rawCoord);
    }

    /**
     * @param  list<array{index: int, name: string}>  $headers
     * @return array<string, int|null>
     */
    private function guessColumnMapping(array $headers): array
    {
        $find = static function (array $keywords) use ($headers): ?int {
            foreach ($headers as $h) {
                $name = strtolower($h['name']);
                foreach ($keywords as $kw) {
                    if (str_contains($name, $kw)) {
                        return $h['index'];
                    }
                }
            }

            return null;
        };

        $latCol = $find(['latitude', 'lintang', 'lat']);
        $lngCol = $find(['longitude', 'bujur', 'lng', 'lon']);
        $coordCol = $find(['koordinat', 'titik', 'coord', 'catatan']);

        return [
            'owner_col' => $find(['pemohon', 'pemilik', 'perusahaan', 'nama']),
            'size_col' => $find(['ukuran', 'spesifikasi', 'dimensi', 'size']),
            'coord_col' => $coordCol,
            'lat_col' => $latCol,
            'lng_col' => $lngCol,
            'address_col' => $find(['alamat', 'lokasi', 'jalan']),
            'resi_col' => $find(['resi', 'kode', 'nomor']),
            'status_col' => $find(['status']),
        ];
    }

    /**
     * @return list<list<string>>
     */
    private function parseCsvString(string $csvContent): array
    {
        $csvContent = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent;

        // Detect delimiter from first non-empty line (, or ;)
        $firstLine = strtok($csvContent, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return [];
        }

        fwrite($stream, $csvContent);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, 0, $delimiter)) !== false) {
            $rows[] = array_map(static fn (?string $cell): string => trim((string) $cell), $row);
        }

        fclose($stream);

        return $rows;
    }

    /**
     * Parse an XLSX file natively using ZipArchive and SimpleXML without extra packages.
     *
     * @return list<list<string>>
     */
    private function parseXlsxFile(string $filePath): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('File Excel (.xlsx) tidak dapat dibuka atau rusak.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($sharedXml);
            if ($sx !== false) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new \RuntimeException('Worksheet pertama tidak ditemukan di dalam file Excel.');
        }

        $xml = @simplexml_load_string($sheetXml);
        if ($xml === false || ! isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $rowNode) {
            $rowValues = [];
            $maxCol = 0;

            foreach ($rowNode->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIdx = $this->columnLettersToIndex($ref);
                $maxCol = max($maxCol, $colIdx);

                $type = (string) ($cell['t'] ?? '');
                $val = '';

                if ($type === 's') {
                    $strIdx = (int) ($cell->v ?? 0);
                    $val = $sharedStrings[$strIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                $rowValues[$colIdx] = trim($val);
            }

            $denseRow = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $denseRow[] = $rowValues[$c] ?? '';
            }
            $rows[] = $denseRow;
        }

        return $rows;
    }

    private function columnLettersToIndex(string $cellRef): int
    {
        if (preg_match('/^([A-Z]+)/i', $cellRef, $m) !== 1) {
            return 0;
        }

        $letters = strtoupper($m[1]);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }
}

