<?php

namespace App\Console\Commands;

use App\Services\GoogleSheetReklameSync;
use Illuminate\Console\Command;

class SyncReklameSheetCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reklames:sync-sheet';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronkan data reklame berstatus Konfirmasi dari Google Spreadsheet';

    /**
     * Execute the console command.
     */
    public function handle(GoogleSheetReklameSync $syncService): int
    {
        $this->info('Mengambil data terbaru dari Google Spreadsheet...');

        try {
            $result = $syncService->sync();
            $this->info("Berhasil sinkronisasi {$result['synced_count']} titik reklame berstatus Konfirmasi.");
            $this->info("Total database saat ini: {$result['total_database_count']} titik ({$result['synced_at']}).");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
