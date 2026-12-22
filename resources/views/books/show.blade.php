@extends('layouts.app')
@section('title', $book->title)

@section('content')
<p><a href="{{ route('books.index') }}">&larr; Daftar buku</a></p>
<div class="row between">
    <h1>{{ $book->title }}</h1>
    <div class="row">
        <a href="{{ route('books.edit', $book) }}" class="btn">Ubah</a>
        <form action="{{ route('books.destroy', $book) }}" method="POST" onsubmit="return confirm('Hapus buku ini?')">
            @csrf @method('DELETE')
            <button class="btn btn-danger">Hapus</button>
        </form>
    </div>
</div>

<div class="card" style="margin-top:16px">
<dl class="detail">
    <dt>ID</dt><dd>{{ $book->id }}</dd>
    <dt>Penulis</dt><dd>{{ $book->author_name ?? '—' }}</dd>
    <dt>Tahun terbit pertama</dt><dd>{{ $book->first_publish_year ?? '—' }}</dd>
    <dt>external_id</dt>
    <dd>
        @if ($book->external_id)
            <span class="mono">{{ $book->external_id }}</span>
            · <a href="https://openlibrary.org{{ $book->external_id }}" target="_blank" rel="noopener noreferrer">lihat di Open Library ↗</a>
        @else
            <span class="badge local">Input lokal</span>
        @endif
    </dd>
    <dt>synced_at</dt><dd>{{ $book->synced_at?->format('d M Y H:i:s') ?? '—' }}</dd>
    <dt>Sinkronisasi terakhir</dt>
    <dd>
        @if ($book->syncLog)
            <a href="{{ route('sync.show', $book->syncLog) }}">#{{ $book->syncLog->id }}</a>
            — q="{{ $book->syncLog->query }}", {{ $book->syncLog->started_at?->format('d M Y H:i') }}
        @else — @endif
    </dd>
    <dt>Dibuat / diubah</dt><dd>{{ $book->created_at?->format('d M Y H:i') }} / {{ $book->updated_at?->format('d M Y H:i') }}</dd>
</dl>
</div>
@endsection
