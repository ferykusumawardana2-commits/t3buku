<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log transaksi setiap proses sinkronisasi dengan Open Library.
     */
    public function up(): void
    {
        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('query')->default('laravel');            // kata kunci parameter q
            $table->string('status', 20)->default('pending');        // pending|running|success|failed
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('total_fetched')->default(0);
            $table->unsignedInteger('total_inserted')->default(0);
            $table->unsignedInteger('total_updated')->default(0);
            $table->unsignedInteger('total_skipped')->default(0);    // data lokal lebih baru / tidak berubah
            $table->unsignedSmallInteger('attempts')->default(0);    // jumlah percobaan HTTP (retry)
            $table->unsignedSmallInteger('http_status')->nullable(); // status HTTP terakhir dari API
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
    }
};
