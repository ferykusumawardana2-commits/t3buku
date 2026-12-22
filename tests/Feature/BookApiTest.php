<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_and_filters_books(): void
    {
        Book::factory()->count(3)->create();
        Book::factory()->external()->create(['title' => 'Laravel Khusus']);

        $this->getJson('/api/books')->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/books?q=Khusus')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/books?source=local')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_store_creates_book_and_sets_synced_at(): void
    {
        $this->postJson('/api/books', ['title' => 'Buku Baru', 'author_name' => 'Penulis', 'first_publish_year' => 2024])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Buku Baru')
            ->assertJsonPath('data.source', 'local');

        $this->assertNotNull(Book::first()->synced_at);
    }

    public function test_store_validates_input_and_rejects_duplicate_external_id(): void
    {
        Book::factory()->create(['external_id' => '/works/OL5W']);

        $this->postJson('/api/books', ['external_id' => '/works/OL5W', 'first_publish_year' => 99999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'external_id', 'first_publish_year']);

        $this->postJson('/api/books', ['title' => 'X', 'external_id' => 'bukan-format'])
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
    }

    public function test_show_update_and_destroy(): void
    {
        $book = Book::factory()->create();

        $this->getJson("/api/books/{$book->id}")->assertOk()->assertJsonPath('data.id', $book->id);
        $this->patchJson("/api/books/{$book->id}", ['title' => 'Diubah'])->assertOk()->assertJsonPath('data.title', 'Diubah');
        $this->putJson("/api/books/{$book->id}", ['author_name' => 'x'])->assertUnprocessable(); // PUT butuh title
        $this->deleteJson("/api/books/{$book->id}")->assertNoContent();
        $this->getJson("/api/books/{$book->id}")->assertNotFound();
    }

    public function test_report_summary(): void
    {
        Book::factory()->count(2)->create(['first_publish_year' => 2015]);
        Book::factory()->external()->create(['first_publish_year' => 2021]);

        $this->getJson('/api/reports/summary')
            ->assertOk()
            ->assertJsonPath('data.books.total', 3)
            ->assertJsonPath('data.books.from_open_library', 1)
            ->assertJsonPath('data.books_per_decade.0.decade', 2010)
            ->assertJsonPath('data.books_per_decade.0.total', 2);
    }
}
