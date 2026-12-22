<?php

namespace App\Services;

use App\Exceptions\OpenLibraryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

/**
 * Klien HTTP untuk Open Library Search API.
 *
 * GET {base_url}/search.json?q=<kata kunci>&fields=key,title,author_name,first_publish_year&limit=<n>
 *
 * - Timeout koneksi/respons ditangani dan di-retry.
 * - HTTP 429 dan 5xx di-retry dengan exponential backoff (menghormati header Retry-After).
 * - Error 4xx lain langsung gagal (tidak ada gunanya mengulang).
 */
class OpenLibraryClient
{
    /** Jumlah percobaan HTTP pada pemanggilan terakhir. */
    public int $lastAttempts = 0;

    /** Status HTTP terakhir yang diterima. */
    public ?int $lastStatus = null;

    /**
     * @return array{num_found:int, docs: array<int, array<string, mixed>>}
     *
     * @throws OpenLibraryException
     */
    public function search(string $query, ?int $limit = null): array
    {
        $limit = min($limit ?? config('openlibrary.limit'), config('openlibrary.max_limit'));
        $maxAttempts = max(1, (int) config('openlibrary.max_attempts'));

        $this->lastAttempts = 0;
        $this->lastStatus = null;

        $params = [
            'q' => $query,
            'fields' => 'key,title,author_name,first_publish_year',
            'limit' => $limit,
        ];

        while (true) {
            $this->lastAttempts++;

            try {
                $response = $this->request()->get(config('openlibrary.search_path'), $params);
            } catch (ConnectionException $e) {
                // Timeout / gagal koneksi
                if ($this->lastAttempts >= $maxAttempts) {
                    throw new OpenLibraryException(
                        'Timeout/gagal koneksi ke Open Library: '.$e->getMessage(),
                        attempts: $this->lastAttempts,
                        previous: $e,
                    );
                }
                $this->wait($this->backoffMs($this->lastAttempts), 'timeout');

                continue;
            }

            $this->lastStatus = $response->status();

            if ($response->successful()) {
                return $this->parse($response);
            }

            $retryable = $response->status() === 429 || $response->serverError();

            if ($retryable && $this->lastAttempts < $maxAttempts) {
                $this->wait($this->retryDelayMs($response), "HTTP {$response->status()}");

                continue;
            }

            throw new OpenLibraryException(
                $response->status() === 429
                    ? 'Batas laju Open Library terlampaui (HTTP 429) setelah beberapa kali percobaan'
                    : 'Open Library mengembalikan respons gagal',
                httpStatus: $response->status(),
                attempts: $this->lastAttempts,
                responseBody: $response->body(),
            );
        }
    }

    protected function request()
    {
        return Http::baseUrl(config('openlibrary.base_url'))
            ->acceptJson()
            ->withUserAgent(config('openlibrary.user_agent'))
            ->timeout(config('openlibrary.timeout'))
            ->connectTimeout(config('openlibrary.connect_timeout'));
    }

    /**
     * @return array{num_found:int, docs: array<int, array<string, mixed>>}
     */
    protected function parse(Response $response): array
    {
        $json = $response->json();

        if (! is_array($json) || ! isset($json['docs']) || ! is_array($json['docs'])) {
            throw new OpenLibraryException(
                'Format respons JSON Open Library tidak dikenali (field docs tidak ada)',
                httpStatus: $response->status(),
                attempts: $this->lastAttempts,
                responseBody: $response->body(),
            );
        }

        return [
            'num_found' => (int) ($json['numFound'] ?? $json['num_found'] ?? count($json['docs'])),
            'docs' => $json['docs'],
        ];
    }

    /** Delay untuk 429/5xx: pakai Retry-After bila ada, kalau tidak exponential backoff. */
    protected function retryDelayMs(Response $response): int
    {
        $retryAfter = $response->header('Retry-After');

        if (is_numeric($retryAfter)) {
            return min((int) $retryAfter * 1000, config('openlibrary.max_backoff_ms'));
        }

        return $this->backoffMs($this->lastAttempts);
    }

    /** Exponential backoff: base * 2^(attempt-1), contoh 1s, 2s, 4s ... */
    protected function backoffMs(int $attempt): int
    {
        $delay = config('openlibrary.backoff_ms') * (2 ** ($attempt - 1));

        return (int) min($delay, config('openlibrary.max_backoff_ms'));
    }

    protected function wait(int $ms, string $reason): void
    {
        Log::warning("Open Library: {$reason}, retry ke-{$this->lastAttempts} dalam {$ms} ms");
        Sleep::usleep($ms * 1000);
    }
}
