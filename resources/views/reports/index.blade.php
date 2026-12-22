@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
@php($b = $summary['books'])
@php($s = $summary['sync'])
<div class="print-only" style="text-align:center;margin-bottom:16px">
    <strong style="font-size:16px">LAPORAN KATALOG BUKU &amp; SINKRONISASI OPEN LIBRARY</strong><br>
    Dicetak {{ now()->format('d M Y H:i') }}
    @if ($summary['period']['from'] || $summary['period']['to'])
        · Periode {{ $summary['period']['from'] ?? 'awal' }} s.d. {{ $summary['period']['to'] ?? 'sekarang' }}
    @endif
</div>

<div class="row between no-print">
    <div>
        <h1>Laporan</h1>
        <p class="sub">Ringkasan katalog buku lokal dan hasil sinkronisasi dari Open Library.</p>
    </div>
    <div class="row">
        <a href="{{ route('reports.books.csv') }}" class="btn">Unduh CSV Buku</a>
        <a href="{{ route('reports.sync.csv') }}" class="btn">Unduh CSV Sinkronisasi</a>
        <button onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
    </div>
</div>

<form method="GET" class="row no-print" style="margin-bottom:20px">
    <label for="from" style="margin:0">Periode sinkronisasi</label>
    <input id="from" type="date" name="from" value="{{ request('from') }}">
    <span class="muted">s.d.</span>
    <input type="date" name="to" value="{{ request('to') }}">
    <button class="btn">Terapkan</button>
    @if (request()->hasAny(['from', 'to']))<a href="{{ route('reports.index') }}" class="muted">Reset</a>@endif
    @error('to')<div class="err">{{ $message }}</div>@enderror
</form>

<h2>Katalog buku</h2>
<div class="stats">
    <div class="stat"><div class="label">Total buku</div><div class="value">{{ $b['total'] }}</div></div>
    <div class="stat"><div class="label">Dari Open Library</div><div class="value">{{ $b['from_open_library'] }}</div></div>
    <div class="stat"><div class="label">Input lokal</div><div class="value">{{ $b['local_only'] }}</div></div>
    <div class="stat"><div class="label">Tanpa penulis</div><div class="value">{{ $b['without_author'] }}</div></div>
    <div class="stat"><div class="label">Tanpa tahun</div><div class="value">{{ $b['without_year'] }}</div></div>
    <div class="stat"><div class="label">Duplikat external_id</div><div class="value">{{ $b['duplicate_external_ids'] }}</div></div>
</div>

<h2>Sinkronisasi</h2>
<div class="stats">
    <div class="stat"><div class="label">Jumlah proses</div><div class="value">{{ $s['total_runs'] }}</div></div>
    <div class="stat"><div class="label">Berhasil / gagal</div><div class="value">{{ $s['success'] }} / {{ $s['failed'] }}</div></div>
    <div class="stat"><div class="label">Tingkat keberhasilan</div><div class="value">{{ $s['success_rate'] }}%</div></div>
    <div class="stat"><div class="label">Data diambil</div><div class="value">{{ $s['total_fetched'] }}</div></div>
    <div class="stat"><div class="label">Baru / diperbarui</div><div class="value">{{ $s['total_inserted'] }} / {{ $s['total_updated'] }}</div></div>
    <div class="stat"><div class="label">Retry HTTP</div><div class="value">{{ $s['total_retries'] }}</div></div>
</div>

<div class="row" style="align-items:flex-start;gap:20px;margin-top:8px">
    <div style="flex:1;min-width:300px">
        <h2>Buku per dekade terbit</h2>
        @php($max = max(array_column($summary['books_per_decade'], 'total') ?: [1]))
        <div class="table-wrap">
        <table>
            <thead><tr><th>Dekade</th><th style="width:55%"></th><th class="num">Jumlah</th></tr></thead>
            <tbody>
            @forelse ($summary['books_per_decade'] as $row)
                <tr>
                    <td>{{ $row['decade'] }}-an</td>
                    <td><div class="bar" style="width: {{ round($row['total'] / $max * 100) }}%"></div></td>
                    <td class="num">{{ $row['total'] }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">Belum ada data tahun terbit.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
    <div style="flex:1;min-width:300px">
        <h2>10 penulis terbanyak</h2>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Penulis</th><th class="num">Buku</th></tr></thead>
            <tbody>
            @forelse ($summary['top_authors'] as $row)
                <tr><td>{{ $row['author_name'] }}</td><td class="num">{{ $row['total'] }}</td></tr>
            @empty
                <tr><td colspan="2" class="muted">Belum ada data penulis.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>

<h2>Log transaksi sinkronisasi (50 terakhir)</h2>
<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>#</th><th>Query</th><th>Status</th><th>started_at</th><th>finished_at</th>
        <th class="num">Fetched</th><th class="num">Inserted</th><th class="num">Updated</th><th class="num">Skipped</th>
        <th class="num">HTTP</th><th>error_message</th>
    </tr>
    </thead>
    <tbody>
    @forelse ($logs as $log)
        <tr>
            <td>{{ $log->id }}</td>
            <td class="mono">{{ $log->query }}</td>
            <td><span class="badge {{ $log->status }}">{{ $log->status }}</span></td>
            <td style="white-space:nowrap">{{ $log->started_at?->format('d/m/Y H:i:s') ?? '—' }}</td>
            <td style="white-space:nowrap">{{ $log->finished_at?->format('d/m/Y H:i:s') ?? '—' }}</td>
            <td class="num">{{ $log->total_fetched }}</td>
            <td class="num">{{ $log->total_inserted }}</td>
            <td class="num">{{ $log->total_updated }}</td>
            <td class="num">{{ $log->total_skipped }}</td>
            <td class="num">{{ $log->http_status ?? '—' }}</td>
            <td class="muted">{{ \Illuminate\Support\Str::limit($log->error_message, 80) ?: '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="11" class="muted">Belum ada log pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
