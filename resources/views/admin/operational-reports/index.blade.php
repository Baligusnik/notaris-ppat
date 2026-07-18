<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Operasional</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; color: #10233f; background: #f6f8fb; }
        main { max-width: 1120px; margin: 0 auto; padding: 28px 18px; }
        a { color: #0b4f9c; }
        header, section { background: #fff; border: 1px solid #dde6f2; border-radius: 10px; padding: 18px; margin-bottom: 16px; }
        h1, h2 { margin: 0 0 10px; }
        form { display: inline-flex; flex-wrap: wrap; gap: 8px; margin: 6px 8px 6px 0; }
        input, button { padding: 9px 12px; border: 1px solid #cdd7e6; border-radius: 8px; }
        button { background: #083a70; color: #fff; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border-bottom: 1px solid #e5ebf4; padding: 10px; text-align: left; vertical-align: top; }
        .flash { background: #e9f7ef; border-color: #bbe3c8; }
    </style>
</head>
<body>
<main>
    <header>
        <a href="{{ route($dashboardRoute) }}">Kembali ke Dashboard</a>
        <h1>Laporan Operasional Internal</h1>
        <p>Laporan ini terpisah dari Repertorium resmi dan disimpan di private storage.</p>
    </header>

    @if(session('admin_message'))
        <section class="flash">{{ session('admin_message') }}</section>
    @endif

    <section>
        <h2>Export Laporan</h2>
        <form method="POST" action="{{ route('admin.operational-reports.monthly.pdf') }}">
            @csrf
            <input name="year" type="number" value="{{ $year }}" min="2000" max="2100" required>
            <input name="month" type="number" value="{{ $month }}" min="1" max="12" required>
            <button type="submit">Bulanan PDF</button>
        </form>
        <form method="POST" action="{{ route('admin.operational-reports.monthly.excel') }}">
            @csrf
            <input name="year" type="number" value="{{ $year }}" min="2000" max="2100" required>
            <input name="month" type="number" value="{{ $month }}" min="1" max="12" required>
            <button type="submit">Bulanan Excel</button>
        </form>
        <form method="POST" action="{{ route('admin.operational-reports.annual.pdf') }}">
            @csrf
            <input name="year" type="number" value="{{ $year }}" min="2000" max="2100" required>
            <button type="submit">Tahunan PDF</button>
        </form>
        <form method="POST" action="{{ route('admin.operational-reports.staff.excel') }}">
            @csrf
            <input name="year" type="number" value="{{ $year }}" min="2000" max="2100" required>
            <input name="month" type="number" value="{{ $month }}" min="1" max="12" required>
            <button type="submit">Staff Excel</button>
        </form>
    </section>

    <section>
        <h2>Ringkasan {{ $monthly['month_label'] }}</h2>
        <table>
            <thead><tr><th>Indikator</th><th>Nilai</th><th>Status</th><th>Catatan</th></tr></thead>
            <tbody>
            @foreach($monthly['rows'] as $row)
                <tr><td>{{ $row['metric'] }}</td><td>{{ $row['value'] }}</td><td>{{ $row['status'] }}</td><td>{{ $row['note'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <section>
        <h2>Export Terbaru</h2>
        <table>
            <thead><tr><th>Nama File</th><th>Jenis</th><th>Format</th><th>Ukuran</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($exports as $export)
                <tr>
                    <td>{{ $export->file_name }}</td>
                    <td>{{ $export->report_type }}</td>
                    <td>{{ strtoupper($export->format) }}</td>
                    <td>{{ number_format($export->file_size) }} byte</td>
                    <td><a href="{{ route('admin.operational-reports.download', $export) }}">Download</a></td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada export laporan operasional.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
