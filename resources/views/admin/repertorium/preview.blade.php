<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview {{ $document['title'] }}</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f5f7fb;color:#102447;margin:0}.page{max-width:1180px;margin:0 auto;padding:28px}.paper{background:white;border:1px solid #dbe3ef;padding:28px;box-shadow:0 18px 40px rgba(16,36,71,.08);position:relative;overflow:auto}.draft{position:absolute;inset:42% auto auto 22%;font-size:64px;font-weight:900;color:rgba(195,145,33,.16);transform:rotate(-14deg);pointer-events:none}.head{text-align:center;border-bottom:2px solid #102447;padding-bottom:12px;margin-bottom:18px}.head h1{font-size:22px;margin:10px 0 4px}.meta{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:14px}.meta div{border:1px solid #e0e7f1;padding:10px}.warn{background:#fff8e5;border:1px solid #f1cf79;padding:10px;margin-bottom:12px}.nihil{font-size:22px;text-align:center;padding:48px;border:1px dashed #9aa9bd}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;font-size:13px}th,td{border:1px solid #cfd9e8;padding:8px;text-align:left;vertical-align:top}th{background:#eaf1f8}.actions{display:flex;gap:8px;margin-bottom:16px}.btn{background:#0b3568;color:#fff;padding:10px 14px;text-decoration:none;border-radius:8px;font-weight:700}.btn.light{background:#edf3fb;color:#0b3568}@media print{body{background:white}.actions{display:none}.paper{box-shadow:none;border:0}.page{max-width:none;padding:0}}
    </style>
</head>
<body>
<main class="page">
    <div class="actions">
        <a class="btn light" href="{{ route('admin.repertorium.show', $period) }}">Kembali</a>
        <button class="btn" onclick="window.print()">Cetak Preview</button>
    </div>
    <section class="paper">
        @if($document['is_draft'])
            <div class="draft">DRAFT</div>
        @endif
        <header class="head">
            <strong>{{ $document['office']['name'] }}</strong><br>
            <span>{{ $document['office']['notary_name'] }}</span><br>
            <small>{{ $document['office']['address'] }} | {{ $document['office']['phone'] }} | {{ $document['office']['email'] }}</small>
            <h1>{{ $document['title'] }}</h1>
            <small>{{ $document['month_label'] }} {{ $document['year'] }}</small>
        </header>
        <section class="meta">
            <div><small>Jenis</small><br><strong>{{ $document['type_label'] }}</strong></div>
            <div><small>Status</small><br><strong>{{ strtoupper($document['period_status']) }}</strong></div>
            <div><small>Jumlah Entry</small><br><strong>{{ $document['entry_count'] }}</strong></div>
            <div><small>Template</small><br><strong>{{ $document['template_version'] }}</strong></div>
        </section>
        @foreach($document['validation_report'] as $check)
            @if($check['status'] !== 'ready')
                <div class="warn"><strong>{{ strtoupper($check['status']) }}</strong> - {{ $check['check'] }}: {{ $check['message'] }}</div>
            @endif
        @endforeach
        @if($document['is_nihil'])
            <div class="nihil">{{ $document['nihil_text'] }}</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        @foreach($document['columns'] as $column)
                            <th>{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($document['rows'] as $row)
                        <tr>
                            @foreach($document['columns'] as $column)
                                <td>{{ $row[$column['key']] ?? '-' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</main>
</body>
</html>
