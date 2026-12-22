<?php

namespace App\Console\Commands;

use App\Jobs\SyncBooksJob;
use App\Models\SyncLog;
use Illuminate\Console\Command;

class SyncBooksCommand extends Command
{
    protected $signature = 'books:sync
                            {q? : Kata kunci pencarian Open Library (default dari config)}
                            {--limit= : Jumlah data maksimal (1-100)}
                            {--queue : Kirim ke antrean, bukan dijalankan langsung}';

    protected $description = 'Sinkronkan katalog buku dari Open Library Search API';

    public function handle(): int
    {
        $query = $this->argument('q') ?: config('openlibrary.default_query');
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;

        $log = SyncLog::create(['query' => $query, 'status' => SyncLog::STATUS_PENDING]);

        if ($this->option('queue')) {
            SyncBooksJob::dispatch($log, $limit);
            $this->info("Sinkronisasi #{$log->id} dikirim ke antrean. Jalankan: php artisan queue:work");

            return self::SUCCESS;
        }

        SyncBooksJob::dispatchSync($log, $limit);
        $log->refresh();

        $this->table(
            ['ID', 'Query', 'Status', 'Fetched', 'Inserted', 'Updated', 'Skipped', 'Attempts', 'HTTP'],
            [[$log->id, $log->query, $log->status, $log->total_fetched, $log->total_inserted,
                $log->total_updated, $log->total_skipped, $log->attempts, $log->http_status]]
        );

        if ($log->error_message) {
            $this->warn($log->error_message);
        }

        return $log->status === SyncLog::STATUS_SUCCESS ? self::SUCCESS : self::FAILURE;
    }
}
