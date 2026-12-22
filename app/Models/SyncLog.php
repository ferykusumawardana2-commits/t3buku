<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SyncLog extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'query',
        'status',
        'started_at',
        'finished_at',
        'total_fetched',
        'total_inserted',
        'total_updated',
        'total_skipped',
        'attempts',
        'http_status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'total_fetched' => 'integer',
            'total_inserted' => 'integer',
            'total_updated' => 'integer',
            'total_skipped' => 'integer',
            'attempts' => 'integer',
            'http_status' => 'integer',
        ];
    }

    /** Buku-buku yang terakhir kali disentuh oleh sinkronisasi ini. */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /** Durasi proses dalam detik (null jika belum selesai). */
    public function durationSeconds(): ?float
    {
        if (! $this->started_at || ! $this->finished_at) {
            return null;
        }

        return round($this->started_at->diffInMilliseconds($this->finished_at) / 1000, 2);
    }
}
