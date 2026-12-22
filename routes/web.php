<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SyncLogController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/books');

Route::resource('books', BookController::class);

Route::get('sync', [SyncLogController::class, 'index'])->name('sync.index');
Route::post('sync', [SyncLogController::class, 'store'])->name('sync.store')->middleware('throttle:sync');
Route::get('sync/{syncLog}', [SyncLogController::class, 'show'])->name('sync.show');

Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('reports/books.csv', [ReportController::class, 'booksCsv'])->name('reports.books.csv');
Route::get('reports/sync-logs.csv', [ReportController::class, 'syncLogsCsv'])->name('reports.sync.csv');
