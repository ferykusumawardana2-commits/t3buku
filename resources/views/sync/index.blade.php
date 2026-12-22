@extends('layouts.app')
@section('title', 'Sinkronisasi')

@section('content')
<h1>Sinkronisasi Open Library</h1>
<p class="sub">Mengambil data dari <span class="mono">GET https://openlibrary.org/search.json?q=…</span>
    lalu memetakan <span class="mono">key → external_id</span>. Konflik diselesaikan dengan last-write-wins berbasis <span class="mono">synced_at</span>.</p>

<div class="card" style="margin-bottom:24px">
<form method="POST" action="{{ route('sync.store') }}" class="row" style="align-items:flex-end">
    @csrf
    <div>
        <label for="q">Kata kunci (q)</label>
        <input id="q" name="q" value="{{ old('q', config('openlibrary.default_query')) }}" required minlength="2" maxlength="100">
        @error('q')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div>
        <label for="limit">Limit</label>
        <input id="limit" name="limit" type="number" min="1" max="{{ config('openlibrary.max_limit') }}"
               value="{{ old('limit', config('openlibrary.limit')) }}" style="width:100px">
        @error('limit')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div>
        <label style="font-weight:400"><input type="checkbox" name="async" value="1"> Lewat antrean (queue)</label>
    </div>
    <button class="btn btn-primary">Jalankan Sinkronisasi</button>
</form>
</div>

<h2>Riwayat (tabel sync_logs)</h2>
<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>#</th><th>Query</th><th>Status</th><th>Mulai</th><th class="num">Durasi</th>
        <th class="num">Fetched</th><th class="num">Baru</th><th class="num">Update</th><th class="num">Skip</th>
        <th class="num">Percobaan</th><th>Error</th>
    </tr>
    </thead>
    <tbody>
    @forelse ($logs as $log)
        <tr>
            <td><a href="{{ route('sync.show', $log) }}">{{ $log->id }}</a></td>
            <td class="mono">{{ $log->query }}</td>
            <td><span class="badge {{ $log->status }}">{{ $log->status }}</span></td>
            <td class="muted" style="white-space:nowrap">{{ $log->started_at?->format('d M Y H:i:s') ?? '—' }}</td>
            <td class="num">{{ $log->durationSeconds() !== null ? $log->durationSeconds().' s' : '—' }}</td>
            <td class="num">{{ $log->total_fetched }}</td>
            <td class="num">{{ $log->total_inserted }}</td>
            <td class="num">{{ $log->total_updated }}</td>
            <td class="num">{{ $log->total_skipped }}</td>
            <td class="num">{{ $log->attempts }}</td>
            <td class="muted">{{ \Illuminate\Support\Str::limit($log->error_message, 60) ?: '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="11" class="muted">Belum ada sinkronisasi.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $logs->links() }}
@endsection
