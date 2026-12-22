<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\SyncLog;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $summary = $reports->summary($request->query('from'), $request->query('to'));

        $logs = SyncLog::query()
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('started_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('started_at', '<=', $d))
            ->latest('id')->limit(50)->get();

        return view('reports.index', compact('summary', 'logs'));
    }

    public function booksCsv(): StreamedResponse
    {
        return $this->csv('laporan-buku-'.now()->format('Ymd-His').'.csv',
            ['id', 'external_id', 'title', 'author_name', 'first_publish_year', 'synced_at', 'sync_log_id'],
            Book::orderBy('id')->lazy(),
            fn (Book $b) => [$b->id, $b->external_id, $b->title, $b->author_name, $b->first_publish_year,
                $b->synced_at?->toDateTimeString(), $b->sync_log_id]);
    }

    public function syncLogsCsv(): StreamedResponse
    {
        return $this->csv('laporan-sinkronisasi-'.now()->format('Ymd-His').'.csv',
            ['id', 'query', 'status', 'started_at', 'finished_at', 'total_fetched', 'total_inserted',
                'total_updated', 'total_skipped', 'attempts', 'http_status', 'error_message'],
            SyncLog::orderBy('id')->lazy(),
            fn (SyncLog $l) => [$l->id, $l->query, $l->status, $l->started_at?->toDateTimeString(),
                $l->finished_at?->toDateTimeString(), $l->total_fetched, $l->total_inserted, $l->total_updated,
                $l->total_skipped, $l->attempts, $l->http_status, $l->error_message]);
    }

    protected function csv(string $filename, array $header, iterable $rows, callable $map): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows, $map) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, $header);
            foreach ($rows as $row) {
                // Cegah CSV/formula injection saat dibuka di Excel
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $map($row)));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
