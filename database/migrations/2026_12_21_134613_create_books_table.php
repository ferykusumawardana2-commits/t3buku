<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Katalog buku lokal. external_id = work key Open Library (mis. /works/OL123W)
     * dan menjadi kunci sinkronisasi untuk mencegah duplikasi.
     */
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('external_id')->nullable()->unique(); // null = buku input manual
            $table->string('title');
            $table->string('author_name')->nullable();
            $table->unsignedSmallInteger('first_publish_year')->nullable();
            $table->timestamp('synced_at')->nullable();          // dasar aturan last-write-wins
            $table->foreignId('sync_log_id')->nullable()
                ->constrained('sync_logs')->nullOnDelete();      // sinkronisasi terakhir yang menyentuh buku
            $table->timestamps();

            $table->index('title');
            $table->index('first_publish_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
