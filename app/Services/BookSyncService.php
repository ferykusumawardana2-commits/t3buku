<?php

namespace App\Services;

use App\Exceptions\OpenLibraryException;
use App\Models\Book;
use App\Models\SyncLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Menyinkronkan hasil pencarian Open Library ke tabel books lokal.
 *
 * Pemetaan field:
 *   docs[].key                  -> books.external_id  (kunci sinkronisasi, unik)
 *   docs[].title                -> books.title
 *   docs[].author_name (array)  -> books.author_name  (digabung koma)
 *   docs[].first_publish_year   -> books.first_publish_year
 *   waktu pengambilan data      -> books.synced_at
 *
 * Aturan konflik last-write-wins berbasis synced_at:
 *   - external_id belum ada           -> INSERT
 *   - synced_at lokal lebih baru       -> SKIP (data lokal yang menang)
 *   - synced_at remote lebih baru:
 *       - isi berbeda                  -> UPDATE
 *       - isi sama                     -> SKIP (tidak ada perubahan)
 */
class BookSyncService
{
    public function __construct(private OpenLibraryClient $client) {}

    public function run(SyncLog $log, ?int $limit = null): SyncLog
    {
        $log->update([
            'status' => SyncLog::STATUS_RUNNING,
            'started_at' => now(),
            'finished_at' => null,
            'error_message' => null,
        ]);

        try {
            $result = $this->client->search($log->query, $limit);
            $remoteSyncedAt = now();

            $counts = DB::transaction(fn () => $this->apply($log, $result['docs'], $remoteSyncedAt));

            $log->update([
                'status' => SyncLog::STATUS_SUCCESS,
                'total_fetched' => count($result['docs']),
                'total_inserted' => $counts['inserted'],
                'total_updated' => $counts['updated'],
                'total_skipped' => $counts['skipped'],
                'attempts' => $this->client->lastAttempts,
                'http_status' => $this->client->lastStatus,
                'error_message' => $counts['errors'] ? implode("\n", $counts['errors']) : null,
                'finished_at' => now(),
            ]);
        } catch (OpenLibraryException $e) {
            $this->fail($log, $e->toLogMessage(), $e->httpStatus, $e->attempts);
        } catch (Throwable $e) {
            $this->fail($log, get_class($e).': '.$e->getMessage(), $this->client->lastStatus, $this->client->lastAttempts);
        }

        return $log->refresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $docs
     * @return array{inserted:int, updated:int, skipped:int, errors: array<int, string>}
     */
    protected function apply(SyncLog $log, array $docs, Carbon $remoteSyncedAt): array
    {
        $counts = ['inserted' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];

        foreach ($docs as $i => $doc) {
            $data = $this->map($doc);

            if ($data === null) {
                $counts['skipped']++;
                $counts['errors'][] = "Dokumen #{$i} dilewati: key/title kosong";

                continue;
            }

            $book = Book::where('external_id', $data['external_id'])->first();

            if (! $book) {
                Book::create($data + ['synced_at' => $remoteSyncedAt, 'sync_log_id' => $log->id]);
                $counts['inserted']++;

                continue;
            }

            // Last-write-wins: data lokal yang ditulis setelah data remote diambil tetap dipertahankan
            if ($book->synced_at && $book->synced_at->greaterThan($remoteSyncedAt)) {
                $counts['skipped']++;

                continue;
            }

            $book->fill($data);

            if ($book->isDirty()) {
                $book->synced_at = $remoteSyncedAt;
                $book->sync_log_id = $log->id;
                $book->save();
                $counts['updated']++;
            } else {
                $counts['skipped']++;
            }
        }

        return $counts;
    }

    /**
     * @param  array<string, mixed>  $doc
     * @return array{external_id:string, title:string, author_name:?string, first_publish_year:?int}|null
     */
    public function map(array $doc): ?array
    {
        $key = trim((string) ($doc['key'] ?? ''));
        $title = trim((string) ($doc['title'] ?? ''));

        if ($key === '' || $title === '') {
            return null;
        }

        $authors = $doc['author_name'] ?? null;
        $author = is_array($authors) ? implode(', ', array_filter($authors)) : (is_string($authors) ? $authors : null);

        $year = $doc['first_publish_year'] ?? null;

        return [
            'external_id' => mb_substr($key, 0, 255),
            'title' => mb_substr($title, 0, 255),
            'author_name' => $author !== null && $author !== '' ? mb_substr($author, 0, 255) : null,
            'first_publish_year' => is_numeric($year) ? (int) $year : null,
        ];
    }

    protected function fail(SyncLog $log, string $message, ?int $status, int $attempts): void
    {
        $log->update([
            'status' => SyncLog::STATUS_FAILED,
            'error_message' => $message,
            'http_status' => $status,
            'attempts' => $attempts,
            'finished_at' => now(),
        ]);
    }
}
