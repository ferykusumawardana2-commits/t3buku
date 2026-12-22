<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SyncLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'query' => $this->query,
            'status' => $this->status,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'duration_seconds' => $this->durationSeconds(),
            'total_fetched' => $this->total_fetched,
            'total_inserted' => $this->total_inserted,
            'total_updated' => $this->total_updated,
            'total_skipped' => $this->total_skipped,
            'attempts' => $this->attempts,
            'http_status' => $this->http_status,
            'error_message' => $this->error_message,
            'books_count' => $this->whenCounted('books'),
            'books' => BookResource::collection($this->whenLoaded('books')),
        ];
    }
}
