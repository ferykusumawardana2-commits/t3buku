<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncRequest;
use App\Http\Resources\SyncLogResource;
use App\Jobs\SyncBooksJob;
use App\Models\SyncLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * GET  /api/sync-logs          daftar log sinkronisasi
 * POST /api/sync-logs          jalankan sinkronisasi baru (membuat resource log)
 * GET  /api/sync-logs/{log}    detail log + buku yang disentuh
 */
class SyncController extends Controller
{
    public function index(Request $request)
    {
        $logs = SyncLog::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->withCount('books')
            ->latest('id')
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 100));

        return SyncLogResource::collection($logs);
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

            return (new SyncLogResource($log))->response()->setStatusCode(Response::HTTP_ACCEPTED);
        }

        SyncBooksJob::dispatchSync($log, $limit);
        $log->refresh();

        $status = $log->status === SyncLog::STATUS_SUCCESS
            ? Response::HTTP_CREATED
            : Response::HTTP_BAD_GATEWAY; // API eksternal gagal

        return (new SyncLogResource($log))->response()->setStatusCode($status);
    }

    public function show(SyncLog $syncLog)
    {
        return new SyncLogResource($syncLog->load('books')->loadCount('books'));
    }
}
