<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Histori Export Repertorium</title>
    <style>
        body{background:#f6f8fb;color:#102447;font-family:Arial,sans-serif;margin:0}.wrap{max-width:1100px;margin:0 auto;padding:28px}.card{background:#fff;border:1px solid #dbe3ef;border-radius:12px;padding:18px;margin-bottom:16px}.btn{background:#0b3568;color:#fff;padding:9px 12px;border-radius:8px;text-decoration:none;font-weight:700}.btn.light{background:#edf3fb;color:#0b3568}table{width:100%;border-collapse:collapse}th,td{border-bottom:1px solid #e5ebf4;padding:10px;text-align:left}th{font-size:12px;text-transform:uppercase;color:#68758e}
    </style>
</head>
<body>
<main class="wrap">
    <header class="card">
        <h1>Histori Export Repertorium</h1>
        <a class="btn light" href="{{ route('admin.repertorium.index') }}">Kembali</a>
    </header>
    <section class="card">
        <table>
            <thead><tr><th>Waktu</th><th>Jenis/Rekap</th><th>Format</th><th>Draft</th><th>Template</th><th>Pembuat</th><th>Ukuran</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($exports as $export)
                <tr>
                    <td>{{ $export->generated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $export->report_type }} {{ $export->period ? '· '.$export->period->typeLabel() : '' }}</td>
                    <td>{{ strtoupper($export->format) }}</td>
                    <td>{{ $export->is_draft ? 'Ya' : 'Tidak' }}</td>
                    <td>{{ $export->template_version }}</td>
                    <td>{{ $export->generatedBy?->name ?? '-' }}</td>
                    <td>{{ number_format($export->file_size / 1024, 1) }} KB</td>
                    <td><a class="btn" href="{{ route('admin.repertorium.exports.download', $export) }}">Download</a></td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada export.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $exports->links() }}
    </section>
</main>
</body>
</html>
