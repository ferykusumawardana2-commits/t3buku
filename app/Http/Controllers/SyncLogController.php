<?php

namespace App\Http\Controllers;

use App\Http\Requests\SyncRequest;
use App\Jobs\SyncBooksJob;
use App\Models\SyncLog;

class SyncLogController extends Controller
{
    public function index()
    {
        $logs = SyncLog::withCount('books')->latest('id')->paginate(15);

        return view('sync.index', compact('logs'));
    }

    public function store(SyncRequest $request)
    {
        $log = SyncLog::create([
            'query' => $request->validated('q') ?: config('openlibrary.default_query'),
            'status' => SyncLog::STATUS_PENDING,
        ]);
        $limit = $request->validated('limit');

        if ($request->boolean('async')) {
            SyncBooksJob::dispatch($log, $limit);

            return redirect()->route('sync.show', $log)
                ->with('status', 'Sinkronisasi dikirim ke antrean. Jalankan php artisan queue:work.');
        }

        SyncBooksJob::dispatchSync($log, $limit);
        $log->refresh();

        return redirect()->route('sync.show', $log)->with(
            $log->status === SyncLog::STATUS_SUCCESS ? 'status' : 'error',
            $log->status === SyncLog::STATUS_SUCCESS
                ? "Sinkronisasi selesai: {$log->total_inserted} baru, {$log->total_updated} diperbarui, {$log->total_skipped} dilewati."
                : 'Sinkronisasi gagal. Lihat pesan error di bawah.'
        );
    }

    public function show(SyncLog $syncLog)
    {
        $books = $syncLog->books()->orderBy('title')->paginate(20);

        return view('sync.show', ['log' => $syncLog, 'books' => $books]);
    }
}
