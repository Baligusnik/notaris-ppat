<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Administrasi Repertorium</title>
    <style>
        body{background:#f6f8fb;color:#102447;font-family:Arial,sans-serif;margin:0}.wrap{max-width:1180px;margin:0 auto;padding:28px}.card{background:#fff;border:1px solid #dbe3ef;border-radius:12px;padding:18px;margin-bottom:16px}.form{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;align-items:end}.form input,.form select{width:100%;box-sizing:border-box;border:1px solid #d2dbea;border-radius:8px;padding:10px}.btn{border:0;background:#0b3568;color:#fff;padding:10px 14px;border-radius:8px;text-decoration:none;font-weight:700;display:inline-block}.btn.light{background:#edf3fb;color:#0b3568}.actions{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}table{width:100%;border-collapse:collapse}th,td{border-bottom:1px solid #e5ebf4;padding:10px;text-align:left}th{font-size:12px;text-transform:uppercase;color:#68758e}@media(max-width:800px){.form{display:block}.form label{display:block;margin-bottom:10px}table{display:block;overflow-x:auto}}
    </style>
</head>
<body>
<main class="wrap">
    <header class="card">
        <h1>Laporan Administrasi Repertorium</h1>
        <a class="btn light" href="{{ route('admin.repertorium.index') }}">Kembali</a>
    </header>

    @if(session('admin_message'))
        <section class="card"><strong>{{ session('admin_message') }}</strong></section>
    @endif

    <section class="card">
        <form class="form" method="GET" action="{{ route('admin.repertorium.reports.index') }}">
            <label>Tahun
                <input type="number" name="year" min="2000" max="2100" value="{{ $filters['year'] }}">
            </label>
            <label>Bulan
                <input type="number" name="month" min="1" max="12" value="{{ $filters['month'] }}">
            </label>
            <label>Jenis
                <select name="type">
                    <option value="">Semua jenis</option>
                    @foreach($types as $code => $label)
                        <option value="{{ $code }}" @selected($filters['type'] === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn" type="submit">Filter</button>
        </form>
    </section>

    <section class="card">
        <h2>Rekap Bulanan {{ $monthly['month_label'] }} {{ $monthly['year'] }}</h2>
        <div class="actions">
            <form method="POST" action="{{ route('admin.repertorium.reports.monthly.pdf') }}">@csrf @foreach($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach <button class="btn" type="submit">Export PDF</button></form>
            <form method="POST" action="{{ route('admin.repertorium.reports.monthly.excel') }}">@csrf @foreach($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach <button class="btn" type="submit">Export Excel</button></form>
        </div>
        <table>
            <thead><tr>@foreach($monthly['columns'] as $column)<th>{{ $column['label'] }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach($monthly['rows'] as $row)
                <tr>@foreach($monthly['columns'] as $column)<td>{{ is_bool($row[$column['key']] ?? null) ? (($row[$column['key']] ?? false) ? 'Ya' : 'Tidak') : ($row[$column['key']] ?? '-') }}</td>@endforeach</tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <section class="card">
        <h2>Rekap Tahunan {{ $annual['year'] }}</h2>
        <div class="actions">
            <form method="POST" action="{{ route('admin.repertorium.reports.annual.pdf') }}">@csrf @foreach($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach <button class="btn" type="submit">Export PDF</button></form>
            <form method="POST" action="{{ route('admin.repertorium.reports.annual.excel') }}">@csrf @foreach($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach <button class="btn" type="submit">Export Excel</button></form>
        </div>
        <table>
            <thead><tr>@foreach($annual['columns'] as $column)<th>{{ $column['label'] }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach($annual['rows'] as $row)
                <tr>@foreach($annual['columns'] as $column)<td>{{ $row[$column['key']] ?? '-' }}</td>@endforeach</tr>
            @endforeach
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
