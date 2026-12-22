@extends('layouts.app')
@section('title', 'Sinkronisasi #'.$log->id)

@section('content')
<p><a href="{{ route('sync.index') }}">&larr; Riwayat sinkronisasi</a></p>
<h1>Sinkronisasi #{{ $log->id }} <span class="badge {{ $log->status }}">{{ $log->status }}</span></h1>
<p class="sub">q = <span class="mono">{{ $log->query }}</span></p>

<div class="stats">
    <div class="stat"><div class="label">Diambil (fetched)</div><div class="value">{{ $log->total_fetched }}</div></div>
    <div class="stat"><div class="label">Data baru</div><div class="value">{{ $log->total_inserted }}</div></div>
    <div class="stat"><div class="label">Diperbarui</div><div class="value">{{ $log->total_updated }}</div></div>
    <div class="stat"><div class="label">Dilewati</div><div class="value">{{ $log->total_skipped }}</div></div>
    <div class="stat"><div class="label">Percobaan HTTP</div><div class="value">{{ $log->attempts }}</div></div>
</div>

<div class="card" style="margin-top:16px">
<dl class="detail">
    <dt>Mulai</dt><dd>{{ $log->started_at?->format('d M Y H:i:s') ?? '—' }}</dd>
    <dt>Selesai</dt><dd>{{ $log->finished_at?->format('d M Y H:i:s') ?? '—' }}</dd>
    <dt>Durasi</dt><dd>{{ $log->durationSeconds() !== null ? $log->durationSeconds().' detik' : '—' }}</dd>
    <dt>Status HTTP terakhir</dt><dd>{{ $log->http_status ?? '—' }}</dd>
</dl>
@if ($log->error_message)
    <h2>Pesan error</h2>
    <pre class="error">{{ $log->error_message }}</pre>
@endif
</div>

<h2>Buku yang disentuh sinkronisasi ini ({{ $books->total() }})</h2>
<div class="table-wrap">
<table>
    <thead><tr><th>Judul</th><th>Penulis</th><th class="num">Tahun</th><th>external_id</th></tr></thead>
    <tbody>
    @forelse ($books as $book)
        <tr>
            <td><a href="{{ route('books.show', $book) }}">{{ $book->title }}</a></td>
            <td>{{ $book->author_name ?? '—' }}</td>
            <td class="num">{{ $book->first_publish_year ?? '—' }}</td>
            <td class="mono">{{ $book->external_id }}</td>
        </tr>
    @empty
        <tr><td colspan="4" class="muted">Tidak ada buku baru/diperbarui pada sinkronisasi ini.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $books->links() }}
@endsection
