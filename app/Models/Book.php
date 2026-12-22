<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Book extends Model
{
    /** @use HasFactory<\Database\Factories\BookFactory> */
    use HasFactory;

    protected $fillable = [
        'external_id',
        'title',
        'author_name',
        'first_publish_year',
        'synced_at',
        'sync_log_id',
    ];

    protected function casts(): array
    {
        return [
            'first_publish_year' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    /** Sinkronisasi terakhir yang membuat/memperbarui buku ini. */
    public function syncLog(): BelongsTo
    {
        return $this->belongsTo(SyncLog::class);
    }

    /** true jika buku berasal dari Open Library. */
    public function isExternal(): bool
    {
        return $this->external_id !== null;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('author_name', 'like', "%{$term}%")
                ->orWhere('external_id', 'like', "%{$term}%");
        });
    }

    public function scopeSource(Builder $query, ?string $source): Builder
    {
        return match ($source) {
            'external' => $query->whereNotNull('external_id'),
            'local' => $query->whereNull('external_id'),
            default => $query,
        };
    }
}
