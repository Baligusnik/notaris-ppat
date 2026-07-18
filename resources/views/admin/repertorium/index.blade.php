@php
    $monthNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $statusLabels = ['open'=>'Open','locked'=>'Locked','archived'=>'Archived'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Repertorium Digital</title>
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v={{ filemtime(public_path('css/admin-dashboard.css')) }}">
    <style>
        body{background:#f6f8fb;color:#102447;font-family:'Plus Jakarta Sans',Arial,sans-serif;margin:0}.rep-page{max-width:1180px;margin:0 auto;padding:28px}.rep-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin-bottom:18px}.rep-head p{color:#c39121;font-weight:800;letter-spacing:.12em;margin:0 0 8px}.rep-head h1{font-size:32px;margin:0}.rep-card{background:#fff;border:1px solid #dbe3ef;border-radius:12px;padding:18px;margin-bottom:16px;box-shadow:0 14px 34px rgba(15,38,75,.06)}.rep-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.rep-form{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;align-items:end}.rep-form label{font-size:12px;font-weight:800;color:#62708a}.rep-form input,.rep-form select{width:100%;box-sizing:border-box;border:1px solid #d2dbea;border-radius:8px;padding:10px 11px}.rep-actions{display:flex;gap:8px;flex-wrap:wrap}.rep-btn{border:0;border-radius:8px;background:#0b3568;color:white;font-weight:800;padding:10px 14px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}.rep-btn.light{background:#edf3fb;color:#0b3568}.rep-btn.gold{background:#c39121;color:#fff}.rep-table{width:100%;border-collapse:collapse}.rep-table th,.rep-table td{border-bottom:1px solid #e5ebf4;padding:12px;text-align:left;font-size:14px}.rep-table th{font-size:12px;text-transform:uppercase;letter-spacing:.08em;color:#68758e}.rep-badge{display:inline-flex;border-radius:999px;padding:5px 9px;font-size:12px;font-weight:800;background:#edf3fb;color:#0b3568}.rep-badge.open{background:#e8f8ef;color:#087444}.rep-badge.locked{background:#fff5dc;color:#9a6b00}.rep-badge.nihil{background:#f1f3f7;color:#657086}@media(max-width:760px){.rep-page{padding:16px}.rep-head,.rep-form{display:block}.rep-form label{display:block;margin-bottom:10px}.rep-grid{grid-template-columns:1fr}.rep-table{display:block;overflow-x:auto}}
    </style>
</head>
<body>
<main class="rep-page">
    <header class="rep-head">
        <div>
            <p>REPERTORIUM DIGITAL</p>
            <h1>Periode Bulanan</h1>
            <small>Fondasi periode, penomoran, arsip, dan status NIHIL.</small>
        </div>
        <div class="rep-actions">
            <a class="rep-btn light" href="{{ route('admin.dashboard') }}">Dashboard</a>
            <a class="rep-btn light" href="{{ route('admin.repertorium.archive') }}">Arsip</a>
            <a class="rep-btn light" href="{{ route('admin.repertorium.reports.index') }}">Laporan</a>
            <a class="rep-btn light" href="{{ route('admin.repertorium.exports.index') }}">Histori Export</a>
        </div>
    </header>

    @if(session('admin_message'))
        <section class="rep-card"><strong>{{ session('admin_message') }}</strong></section>
    @endif

    @if($errors->any())
        <section class="rep-card">
            <strong>Periksa kembali input.</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="rep-card">
        <form class="rep-form" method="GET" action="{{ route('admin.repertorium.index') }}">
            <label>Jenis
                <select name="type">
                    <option value="">Semua jenis</option>
                    @foreach($types as $code => $label)
                        <option value="{{ $code }}" @selected($selectedType === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Tahun
                <input type="number" name="year" min="2000" max="2100" value="{{ $selectedYear }}">
            </label>
            <label>Status
                <select name="status">
                    <option value="">Semua status</option>
                    @foreach($statusLabels as $status => $label)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="rep-btn" type="submit">Filter</button>
        </form>
    </section>

    @can('create', App\Models\RepertoriumPeriod::class)
        <section class="rep-card">
            <h2>Mulai Periode Bulanan Baru</h2>
            <form class="rep-form" method="POST" action="{{ route('notaris.repertorium.periods.store') }}">
                @csrf
                <label>Jenis
                    <select name="type" required>
                        @foreach($types as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Bulan
                    <input type="number" name="month" min="1" max="12" value="{{ now()->month }}" required>
                </label>
                <label>Tahun
                    <input type="number" name="year" min="2000" max="2100" value="{{ now()->year }}" required>
                </label>
                <button class="rep-btn gold" type="submit">Buka Periode</button>
            </form>
        </section>
    @endcan

    <section class="rep-card">
        <table class="rep-table">
            <thead>
            <tr>
                <th>Jenis</th>
                <th>Periode</th>
                <th>Status</th>
                <th>Entry</th>
                <th>Dibuka</th>
                <th>Dikunci</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            @forelse($periods as $period)
                <tr>
                    <td>{{ $period->typeLabel() }}</td>
                    <td>{{ $monthNames[$period->month] ?? $period->month }} {{ $period->year }}</td>
                    <td><span class="rep-badge {{ $period->status }}">{{ $statusLabels[$period->status] ?? $period->status }}</span></td>
                    <td>
                        {{ $period->entries_count }}
                        @if($period->entries_count === 0)
                            <span class="rep-badge nihil">NIHIL</span>
                        @endif
                    </td>
                    <td>{{ $period->openedBy?->name ?? '-' }}</td>
                    <td>{{ $period->lockedBy?->name ?? '-' }}</td>
                    <td><a class="rep-btn light" href="{{ route('admin.repertorium.show', $period) }}">Buka</a></td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada periode repertorium.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $periods->links() }}
    </section>
</main>
</body>
</html>
