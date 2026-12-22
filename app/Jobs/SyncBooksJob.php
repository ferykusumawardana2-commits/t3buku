<?php

namespace App\Jobs;

use App\Models\SyncLog;
use App\Services\BookSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * Job sinkronisasi Open Library -> books.
 * Retry HTTP (timeout/429/5xx) sudah ditangani OpenLibraryClient dengan backoff,
 * hasil akhir (sukses/gagal) selalu tercatat di sync_logs.
 */
class SyncBooksJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public SyncLog $syncLog, public ?int $limit = null) {}

    /** Cegah dua sinkronisasi berjalan bersamaan (race condition pada external_id). */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('book-sync'))->releaseAfter(30)->expireAfter(300)];
    }

    public function handle(BookSyncService $service): void
    {
        $service->run($this->syncLog, $this->limit);
    }

    public function failed(\Throwable $e): void
    {
        $this->syncLog->update([
            'status' => SyncLog::STATUS_FAILED,
            'error_message' => 'Job gagal: '.$e->getMessage(),
            'finished_at' => now(),
        ]);
    }
}
