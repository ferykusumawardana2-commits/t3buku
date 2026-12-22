<?php

namespace App\Services;

use App\Models\Book;
use App\Models\SyncLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Agregasi data untuk halaman laporan dan endpoint /api/reports/summary. */
class ReportService
{
    public function summary(?string $from = null, ?string $to = null): array
    {
        $from = $from ? Carbon::parse($from)->startOfDay() : null;
        $to = $to ? Carbon::parse($to)->endOfDay() : null;

        $logs = SyncLog::query()
            ->when($from, fn ($q) => $q->where('started_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('started_at', '<=', $to));

        $totalRuns = (clone $logs)->count();
        $success = (clone $logs)->where('status', SyncLog::STATUS_SUCCESS)->count();

        return [
            'period' => ['from' => $from?->toDateString(), 'to' => $to?->toDateString()],
            'books' => [
                'total' => Book::count(),
                'from_open_library' => Book::whereNotNull('external_id')->count(),
                'local_only' => Book::whereNull('external_id')->count(),
                'without_author' => Book::whereNull('author_name')->count(),
                'without_year' => Book::whereNull('first_publish_year')->count(),
                'duplicate_external_ids' => Book::select('external_id')->whereNotNull('external_id')
                    ->groupBy('external_id')->havingRaw('COUNT(*) > 1')->get()->count(),
            ],
            'sync' => [
                'total_runs' => $totalRuns,
                'success' => $success,
                'failed' => (clone $logs)->where('status', SyncLog::STATUS_FAILED)->count(),
                'success_rate' => $totalRuns ? round($success / $totalRuns * 100, 1) : 0,
                'total_fetched' => (int) (clone $logs)->sum('total_fetched'),
                'total_inserted' => (int) (clone $logs)->sum('total_inserted'),
                'total_updated' => (int) (clone $logs)->sum('total_updated'),
                'total_skipped' => (int) (clone $logs)->sum('total_skipped'),
                'total_retries' => (int) (clone $logs)->where('attempts', '>', 1)->sum(DB::raw('attempts - 1')),
                'last_run_at' => (clone $logs)->max('started_at'),
            ],
            'books_per_decade' => Book::whereNotNull('first_publish_year')
                ->selectRaw('(first_publish_year / 10) * 10 as decade, COUNT(*) as total')
                ->groupBy('decade')->orderBy('decade')->get()
                ->map(fn ($r) => ['decade' => (int) $r->decade, 'total' => (int) $r->total])->all(),
            'top_authors' => Book::whereNotNull('author_name')
                ->select('author_name', DB::raw('COUNT(*) as total'))
                ->groupBy('author_name')->orderByDesc('total')->orderBy('author_name')->limit(10)->get()
                ->map(fn ($r) => ['author_name' => $r->author_name, 'total' => (int) $r->total])->all(),
        ];
    }
}
