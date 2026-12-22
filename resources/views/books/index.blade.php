@extends('layouts.app')
@section('title', 'Daftar Buku')

@section('content')
<div class="row between">
    <div>
        <h1>Daftar Buku</h1>
        <p class="sub">{{ $books->total() }} buku di katalog lokal.</p>
    </div>
    <div class="row">
        <a href="{{ route('sync.index') }}" class="btn">Sinkronkan dari Open Library</a>
        <a href="{{ route('books.create') }}" class="btn btn-primary">+ Tambah Buku</a>
    </div>
</div>

<form method="GET" class="row" style="margin-bottom:16px">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul, penulis, atau external_id" style="flex:1;min-width:240px">
    <select name="source">
        <option value="">Semua sumber</option>
        <option value="external" @selected(request('source') === 'external')>Open Library</option>
        <option value="local" @selected(request('source') === 'local')>Input lokal</option>
    </select>
    <button class="btn">Cari</button>
    @if (request()->hasAny(['q', 'source']))
        <a href="{{ route('books.index') }}" class="muted">Reset</a>
    @endif
</form>

<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th>Judul</th>
            <th>Penulis</th>
            <th class="num">Tahun</th>
            <th>Sumber</th>
            <th>synced_at</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    @forelse ($books as $book)
        <tr>
            <td><a href="{{ route('books.show', $book) }}">{{ $book->title }}</a>
                @if ($book->external_id)<div class="mono muted">{{ $book->external_id }}</div>@endif
            </td>
            <td>{{ $book->author_name ?? '—' }}</td>
            <td class="num">{{ $book->first_publish_year ?? '—' }}</td>
            <td>
                @if ($book->isExternal())
                    <span class="badge external">Open Library</span>
                @else
                    <span class="badge local">Lokal</span>
                @endif
            </td>
            <td class="muted" style="white-space:nowrap">{{ $book->synced_at?->format('d M Y H:i:s') ?? '—' }}</td>
            <td style="white-space:nowrap">
                <a href="{{ route('books.edit', $book) }}" class="btn btn-sm">Ubah</a>
                <form action="{{ route('books.destroy', $book) }}" method="POST" style="display:inline"
                      onsubmit="return confirm('Hapus buku ini?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger">Hapus</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">Belum ada buku. Tambahkan manual atau jalankan sinkronisasi.</td></tr>
    @endforelse
    </tbody>
</table>
</div>

{{ $books->links() }}
@endsection
