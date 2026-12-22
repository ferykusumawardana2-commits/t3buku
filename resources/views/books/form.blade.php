@extends('layouts.app')
@section('title', $book->exists ? 'Ubah Buku' : 'Tambah Buku')

@section('content')
<h1>{{ $book->exists ? 'Ubah Buku' : 'Tambah Buku' }}</h1>
<p class="sub">Setiap simpan akan mengisi <span class="mono">synced_at</span> dengan waktu sekarang (aturan last-write-wins).</p>

<div class="card" style="max-width:640px">
<form method="POST" action="{{ $book->exists ? route('books.update', $book) : route('books.store') }}">
    @csrf
    @if ($book->exists) @method('PUT') @endif

    <div class="field">
        <label for="title">Judul *</label>
        <input id="title" name="title" value="{{ old('title', $book->title) }}" required maxlength="255">
        @error('title')<div class="err">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="author_name">Penulis</label>
        <input id="author_name" name="author_name" value="{{ old('author_name', $book->author_name) }}" maxlength="255">
        @error('author_name')<div class="err">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="first_publish_year">Tahun terbit pertama</label>
        <input id="first_publish_year" name="first_publish_year" type="number" min="1000" max="{{ now()->year + 1 }}"
               value="{{ old('first_publish_year', $book->first_publish_year) }}">
        @error('first_publish_year')<div class="err">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="external_id">external_id (work key Open Library)</label>
        <input id="external_id" name="external_id" class="mono" placeholder="/works/OL12345W"
               value="{{ old('external_id', $book->external_id) }}">
        <div class="hint">Kosongkan untuk buku input manual. Harus unik.</div>
        @error('external_id')<div class="err">{{ $message }}</div>@enderror
    </div>

    <div class="row">
        <button class="btn btn-primary">Simpan</button>
        <a href="{{ $book->exists ? route('books.show', $book) : route('books.index') }}" class="btn">Batal</a>
    </div>
</form>
</div>
@endsection
