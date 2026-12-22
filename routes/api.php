<?php

use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::apiResource('books', BookController::class);

    Route::apiResource('sync-logs', SyncController::class)
        ->only(['index', 'store', 'show'])
        ->parameters(['sync-logs' => 'syncLog'])
        ->middleware('throttle:sync'); // batasi pemicu sinkronisasi (melindungi API eksternal)

    Route::get('reports/summary', ReportController::class)->name('reports.summary');
});
