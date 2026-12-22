<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Katalog Buku') · Katalog Buku Lokal</title>
    <style>
        :root {
            --bg: #f6f5f1; --card: #ffffff; --ink: #1d1f23; --muted: #6b6f76; --line: #e3e1da;
            --accent: #1f5f8b; --accent-soft: #e6eff6; --ok: #2f7a4a; --ok-soft: #e4f2e8;
            --bad: #a8322d; --bad-soft: #f8e5e3; --warn: #8a6100; --warn-soft: #f7efd9;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font: 15px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--bg); color: var(--ink); }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        header.top { background: var(--ink); color: #fff; }
        header.top .wrap { display: flex; align-items: center; gap: 28px; height: 56px; }
        header.top .brand { font-weight: 650; letter-spacing: .2px; color: #fff; }
        header.top nav a { color: #c9ccd1; margin-right: 18px; }
        header.top nav a.active, header.top nav a:hover { color: #fff; text-decoration: none; }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 0 20px; }
        main.wrap { padding-top: 28px; padding-bottom: 60px; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        h2 { font-size: 17px; margin: 28px 0 12px; }
        .sub { color: var(--muted); margin: 0 0 20px; }
        .row { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        .between { justify-content: space-between; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 10px; padding: 20px; }
        table { width: 100%; border-collapse: collapse; background: var(--card); }
        .table-wrap { background: var(--card); border: 1px solid var(--line); border-radius: 10px; overflow-x: auto; }
        th, td { text-align: left; padding: 10px 14px; border-bottom: 1px solid var(--line); vertical-align: top; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); font-weight: 600; background: #fbfaf7; }
        tr:last-child td { border-bottom: 0; }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px; }
        .muted { color: var(--muted); }
        .btn { display: inline-block; border: 1px solid var(--line); background: #fff; color: var(--ink); padding: 8px 14px; border-radius: 7px; font: inherit; cursor: pointer; }
        .btn:hover { text-decoration: none; border-color: #c9c6bc; }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .btn-primary:hover { background: #184d72; }
        .btn-danger { color: var(--bad); }
        .btn-sm { padding: 4px 10px; font-size: 13px; }
        input, select { font: inherit; padding: 8px 10px; border: 1px solid var(--line); border-radius: 7px; background: #fff; }
        label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px; }
        .field { margin-bottom: 16px; }
        .field input { width: 100%; }
        .hint { color: var(--muted); font-size: 13px; margin-top: 4px; }
        .err { color: var(--bad); font-size: 13px; margin-top: 4px; }
        .flash { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; }
        .flash.ok { background: var(--ok-soft); color: var(--ok); }
        .flash.bad { background: var(--bad-soft); color: var(--bad); }
        .badge { display: inline-block; white-space: nowrap; padding: 2px 8px; border-radius: 99px; font-size: 12px; font-weight: 600; }
        .badge.success, .badge.external { background: var(--ok-soft); color: var(--ok); }
        .badge.failed { background: var(--bad-soft); color: var(--bad); }
        .badge.running, .badge.pending { background: var(--warn-soft); color: var(--warn); }
        .badge.local { background: var(--accent-soft); color: var(--accent); }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; }
        .stat { background: var(--card); border: 1px solid var(--line); border-radius: 10px; padding: 14px 16px; }
        .stat .label { color: var(--muted); font-size: 13px; }
        .stat .value { font-size: 26px; font-weight: 650; font-variant-numeric: tabular-nums; }
        dl.detail { display: grid; grid-template-columns: 180px 1fr; gap: 8px 16px; margin: 0; }
        dl.detail dt { color: var(--muted); }
        dl.detail dd { margin: 0; }
        .pagination { display: flex; gap: 4px; list-style: none; padding: 0; margin: 16px 0 0; flex-wrap: wrap; }
        .pagination li a, .pagination li span { display: block; padding: 5px 11px; border: 1px solid var(--line); border-radius: 6px; background: #fff; }
        .pagination li.active span { background: var(--accent); border-color: var(--accent); color: #fff; }
        .pagination li.disabled span { color: #b5b5b5; }
        .bar { height: 10px; background: var(--accent); border-radius: 3px; }
        pre.error { white-space: pre-wrap; background: var(--bad-soft); color: var(--bad); padding: 12px; border-radius: 8px; font-size: 13px; margin: 0; }
        .print-only { display: none; }
        @media print {
            header.top, .no-print, .pagination { display: none !important; }
            .print-only { display: block; }
            body { background: #fff; font-size: 12px; }
            main.wrap { padding: 0; max-width: none; }
            .card, .stat, .table-wrap { border-color: #999; break-inside: avoid; }
            th { background: #eee !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .bar { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<header class="top">
    <div class="wrap">
        <a href="{{ route('books.index') }}" class="brand">Katalog Buku Lokal</a>
        <nav>
            <a href="{{ route('books.index') }}" @class(['active' => request()->routeIs('books.*')])>Buku</a>
            <a href="{{ route('sync.index') }}" @class(['active' => request()->routeIs('sync.*')])>Sinkronisasi</a>
            <a href="{{ route('reports.index') }}" @class(['active' => request()->routeIs('reports.*')])>Laporan</a>
        </nav>
    </div>
</header>
<main class="wrap">
    @if (session('status'))
        <div class="flash ok">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="flash bad">{{ session('error') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
