<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Beberapa buku input manual (tanpa external_id) sebagai data CRUD lokal awal.
     * Data Open Library diisi lewat proses sinkronisasi, bukan seeder.
     */
    public function run(): void
    {
        $books = [
            ['title' => 'Pemrograman Web dengan Laravel', 'author_name' => 'Budi Raharjo', 'first_publish_year' => 2021],
            ['title' => 'Basis Data Relasional', 'author_name' => 'Abdul Kadir', 'first_publish_year' => 2018],
            ['title' => 'Rekayasa Perangkat Lunak', 'author_name' => 'Rosa A. S.', 'first_publish_year' => 2016],
        ];

        foreach ($books as $book) {
            Book::firstOrCreate(['title' => $book['title']], $book);
        }
    }
}
