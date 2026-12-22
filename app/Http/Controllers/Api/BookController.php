<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * REST API katalog buku lokal.
 * GET /api/books, POST /api/books, GET/PUT/PATCH/DELETE /api/books/{book}
 */
class BookController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $books = Book::query()
            ->search($request->query('q'))
            ->source($request->query('source'))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return BookResource::collection($books);
    }

    public function store(BookRequest $request)
    {
        $book = Book::create($request->bookData());

        return (new BookResource($book))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Book $book)
    {
        return new BookResource($book->load('syncLog'));
    }

    public function update(BookRequest $request, Book $book)
    {
        $book->update($request->bookData());

        return new BookResource($book);
    }

    public function destroy(Book $book)
    {
        $book->delete();

        return response()->noContent();
    }
}
