<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\SyncLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_render(): void
    {
        $book = Book::factory()->external()->create();
        $log = SyncLog::create(['query' => 'laravel', 'status' => 'success', 'started_at' => now(), 'finished_at' => now()]);

        foreach (['/books', '/books/create', "/books/{$book->id}", "/books/{$book->id}/edit", '/sync', "/sync/{$log->id}", '/reports'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/')->assertRedirect('/books');
    }

    public function test_web_crud_flow(): void
    {
        $this->post('/books', ['title' => 'Web Book'])->assertRedirect();
        $book = Book::firstWhere('title', 'Web Book');

        $this->put("/books/{$book->id}", ['title' => 'Web Book 2'])->assertRedirect("/books/{$book->id}");
        $this->assertSame('Web Book 2', $book->fresh()->title);

        $this->delete("/books/{$book->id}")->assertRedirect('/books');
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_csv_exports(): void
    {
        Book::factory()->create(['title' => '=HYPERLINK("x")']);

        $csv = $this->get('/reports/books.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv); // formula injection dinetralkan
        $this->get('/reports/sync-logs.csv')->assertOk();
    }
}
