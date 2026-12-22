<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::query()
            ->search($request->query('q'))
            ->source($request->query('source'))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('books.index', compact('books'));
    }

    public function create()
    {
        return view('books.form', ['book' => new Book]);
    }

    public function store(BookRequest $request)
    {
        $book = Book::create($request->bookData());

        return redirect()->route('books.show', $book)->with('status', 'Buku berhasil ditambahkan.');
    }

    public function show(Book $book)
    {
        return view('books.show', ['book' => $book->load('syncLog')]);
    }

    public function edit(Book $book)
    {
        return view('books.form', compact('book'));
    }

    public function update(BookRequest $request, Book $book)
    {
        $book->update($request->bookData());

        return redirect()->route('books.show', $book)->with('status', 'Buku berhasil diperbarui.');
    }

    public function destroy(Book $book)
    {
        $book->delete();

        return redirect()->route('books.index')->with('status', "Buku \"{$book->title}\" dihapus.");
    }
}
