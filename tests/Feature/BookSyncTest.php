<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\SyncLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class BookSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
    }

    private function docs(): array
    {
        return [
            'numFound' => 2,
            'docs' => [
                ['key' => '/works/OL1W', 'title' => 'Laravel Up & Running', 'author_name' => ['Matt Stauffer'], 'first_publish_year' => 2016],
                ['key' => '/works/OL2W', 'title' => 'Beginning Laravel', 'author_name' => ['Sanjib Sinha', 'Co Author'], 'first_publish_year' => 2019],
            ],
        ];
    }

    public function test_sync_inserts_new_books_and_writes_log(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response($this->docs())]);

        $this->postJson('/api/sync-logs', ['q' => 'laravel', 'limit' => 10])
            ->assertCreated()
            ->assertJsonPath('data.status', 'success')
            ->assertJsonPath('data.total_fetched', 2)
            ->assertJsonPath('data.total_inserted', 2)
            ->assertJsonPath('data.total_updated', 0);

        $this->assertDatabaseHas('books', ['external_id' => '/works/OL2W', 'author_name' => 'Sanjib Sinha, Co Author']);
        $this->assertNotNull(Book::firstWhere('external_id', '/works/OL1W')->synced_at);

        Http::assertSent(fn ($r) => str_contains($r->url(), 'search.json')
            && $r['q'] === 'laravel' && (int) $r['limit'] === 10);
    }

    public function test_second_sync_does_not_duplicate_and_updates_changed_data(): void
    {
        Http::fake(['openlibrary.org/*' => Http::sequence()
            ->push($this->docs())
            ->push(['numFound' => 2, 'docs' => [
                ['key' => '/works/OL1W', 'title' => 'Laravel Up & Running (2nd ed.)', 'author_name' => ['Matt Stauffer'], 'first_publish_year' => 2016],
                ['key' => '/works/OL2W', 'title' => 'Beginning Laravel', 'author_name' => ['Sanjib Sinha', 'Co Author'], 'first_publish_year' => 2019],
            ]]),
        ]);

        $this->postJson('/api/sync-logs', ['q' => 'laravel'])->assertCreated();
        $this->travel(1)->minutes();
        $this->postJson('/api/sync-logs', ['q' => 'laravel'])
            ->assertCreated()
            ->assertJsonPath('data.total_inserted', 0)
            ->assertJsonPath('data.total_updated', 1)
            ->assertJsonPath('data.total_skipped', 1);

        $this->assertSame(2, Book::count());
        $this->assertSame('Laravel Up & Running (2nd ed.)', Book::firstWhere('external_id', '/works/OL1W')->title);
    }

    public function test_last_write_wins_keeps_newer_local_data(): void
    {
        // Data lokal ditulis "di masa depan" relatif terhadap waktu data remote diambil
        Book::create([
            'external_id' => '/works/OL1W', 'title' => 'Judul Lokal Terbaru',
            'author_name' => 'Editor Lokal', 'synced_at' => now()->addHour(),
        ]);
        Http::fake(['openlibrary.org/*' => Http::response($this->docs())]);

        $this->postJson('/api/sync-logs', ['q' => 'laravel'])
            ->assertCreated()
            ->assertJsonPath('data.total_inserted', 1)
            ->assertJsonPath('data.total_updated', 0)
            ->assertJsonPath('data.total_skipped', 1);

        $this->assertSame('Judul Lokal Terbaru', Book::firstWhere('external_id', '/works/OL1W')->title);
    }

    public function test_last_write_wins_remote_replaces_older_local_data(): void
    {
        Book::create(['external_id' => '/works/OL1W', 'title' => 'Judul Lama', 'synced_at' => now()->subDay()]);
        Http::fake(['openlibrary.org/*' => Http::response($this->docs())]);

        $this->postJson('/api/sync-logs', ['q' => 'laravel'])->assertJsonPath('data.total_updated', 1);

        $this->assertSame('Laravel Up & Running', Book::firstWhere('external_id', '/works/OL1W')->title);
    }

    public function test_http_429_is_retried_with_backoff_then_succeeds(): void
    {
        Http::fake(['openlibrary.org/*' => Http::sequence()
            ->push('Too Many Requests', 429, ['Retry-After' => '2'])
            ->push('Too Many Requests', 429)
            ->push($this->docs()),
        ]);

        $this->postJson('/api/sync-logs', ['q' => 'laravel'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'success')
            ->assertJsonPath('data.attempts', 3);

        Http::assertSentCount(3);
        Sleep::assertSleptTimes(2);
        Sleep::assertSequence([Sleep::usleep(2_000_000), Sleep::usleep(2_000_000)]); // Retry-After 2s, lalu backoff 1s*2^1
    }

    public function test_persistent_429_fails_and_error_is_logged(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response('{"error":"rate limited"}', 429)]);

        $this->postJson('/api/sync-logs', ['q' => 'laravel'])
            ->assertStatus(502)
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.http_status', 429)
            ->assertJsonPath('data.attempts', 3);

        $log = SyncLog::latest('id')->first();
        $this->assertStringContainsString('HTTP 429', $log->error_message);
        $this->assertStringContainsString('rate limited', $log->error_message);
        $this->assertNotNull($log->finished_at);
        $this->assertSame(0, Book::count());
    }

    public function test_timeout_is_retried_and_logged_when_it_keeps_failing(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        $this->postJson('/api/sync-logs', ['q' => 'laravel'])
            ->assertStatus(502)
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.attempts', 3);

        $this->assertStringContainsString('Timeout', SyncLog::latest('id')->first()->error_message);
    }

    public function test_client_error_is_not_retried(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response('Bad Request', 400)]);

        $this->postJson('/api/sync-logs', ['q' => 'laravel'])->assertStatus(502)->assertJsonPath('data.attempts', 1);
        Http::assertSentCount(1);
    }

    public function test_invalid_documents_are_skipped(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response(['numFound' => 2, 'docs' => [
            ['key' => '/works/OL9W', 'title' => 'Valid'],
            ['title' => 'Tanpa key'],
        ]])]);

        $this->postJson('/api/sync-logs', ['q' => 'laravel'])
            ->assertJsonPath('data.total_inserted', 1)
            ->assertJsonPath('data.total_skipped', 1);
    }

    public function test_sync_log_has_many_books(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response($this->docs())]);
        $id = $this->postJson('/api/sync-logs', ['q' => 'laravel'])->json('data.id');

        $log = SyncLog::find($id);
        $this->assertCount(2, $log->books);
        $this->assertTrue($log->books->first()->syncLog->is($log));

        $this->getJson("/api/sync-logs/{$id}")->assertOk()->assertJsonCount(2, 'data.books');
    }

    public function test_sync_validation(): void
    {
        $this->postJson('/api/sync-logs', ['q' => 'a', 'limit' => 500])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q', 'limit']);
    }

    public function test_artisan_command_runs_sync(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response($this->docs())]);

        $this->artisan('books:sync', ['q' => 'laravel'])->assertSuccessful();
        $this->assertSame(2, Book::count());
    }
}
