@php
    $monthNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $statusLabels = ['open'=>'Open','locked'=>'Locked','archived'=>'Archived'];
    $entryStatusLabels = ['active'=>'Aktif','void'=>'Dibatalkan'];
    $needs = fn(string $field) => in_array($field, $requiredFields, true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $typeLabel }} - Repertorium</title>
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v={{ filemtime(public_path('css/admin-dashboard.css')) }}">
    <style>
        body{background:#f6f8fb;color:#102447;font-family:'Plus Jakarta Sans',Arial,sans-serif;margin:0}.rep-page{max-width:1180px;margin:0 auto;padding:28px}.rep-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin-bottom:18px}.rep-head p{color:#c39121;font-weight:800;letter-spacing:.12em;margin:0 0 8px}.rep-head h1{font-size:30px;margin:0}.rep-card{background:#fff;border:1px solid #dbe3ef;border-radius:12px;padding:18px;margin-bottom:16px;box-shadow:0 14px 34px rgba(15,38,75,.06)}.rep-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.rep-form{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.rep-form label{font-size:12px;font-weight:800;color:#62708a}.rep-form input,.rep-form select,.rep-form textarea{width:100%;box-sizing:border-box;border:1px solid #d2dbea;border-radius:8px;padding:10px 11px}.rep-form textarea{min-height:78px}.rep-form .full{grid-column:1/-1}.rep-actions{display:flex;gap:8px;flex-wrap:wrap}.rep-btn{border:0;border-radius:8px;background:#0b3568;color:white;font-weight:800;padding:10px 14px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}.rep-btn.light{background:#edf3fb;color:#0b3568}.rep-btn.gold{background:#c39121;color:#fff}.rep-btn.danger{background:#b42318}.rep-table{width:100%;border-collapse:collapse}.rep-table th,.rep-table td{border-bottom:1px solid #e5ebf4;padding:12px;text-align:left;font-size:14px;vertical-align:top}.rep-table th{font-size:12px;text-transform:uppercase;letter-spacing:.08em;color:#68758e}.rep-badge{display:inline-flex;border-radius:999px;padding:5px 9px;font-size:12px;font-weight:800;background:#edf3fb;color:#0b3568}.rep-badge.open,.rep-badge.active{background:#e8f8ef;color:#087444}.rep-badge.locked{background:#fff5dc;color:#9a6b00}.rep-badge.void,.rep-badge.nihil{background:#f1f3f7;color:#657086}.rep-entry-actions{display:flex;gap:8px;align-items:flex-start;flex-wrap:wrap}.rep-entry-actions form{display:flex;gap:6px;flex-wrap:wrap}.rep-entry-actions input{border:1px solid #d2dbea;border-radius:8px;padding:8px}@media(max-width:820px){.rep-page{padding:16px}.rep-head,.rep-form{display:block}.rep-form label{display:block;margin-bottom:10px}.rep-grid{grid-template-columns:1fr}.rep-table{display:block;overflow-x:auto}}
    </style>
</head>
<body>
<main class="rep-page">
    <header class="rep-head">
        <div>
            <p>{{ $typeLabel }}</p>
            <h1>{{ $monthNames[$period->month] ?? $period->month }} {{ $period->year }}</h1>
            <small>Status periode: <strong>{{ $statusLabels[$period->status] ?? $period->status }}</strong> @if($period->isNihil()) · NIHIL @endif</small>
            @if($exportPreview['is_draft'] ?? false)
                <br><small><strong>DRAFT - PERIODE BELUM DIKUNCI / TEMPLATE BELUM FINAL</strong></small>
            @endif
        </div>
        <div class="rep-actions">
            <a class="rep-btn light" href="{{ route('admin.repertorium.index') }}">Kembali</a>
            <a class="rep-btn light" href="{{ route('admin.repertorium.periods.preview', $period) }}">Preview</a>
            <form method="POST" action="{{ route('admin.repertorium.exports.pdf', $period) }}">
                @csrf
                @if($exportPreview['is_draft'] ?? false)<input type="hidden" name="draft" value="1">@endif
                <button class="rep-btn" type="submit">{{ ($exportPreview['is_draft'] ?? false) ? 'Export Draft PDF' : 'Export PDF' }}</button>
            </form>
            <form method="POST" action="{{ route('admin.repertorium.exports.excel', $period) }}">
                @csrf
                @if($exportPreview['is_draft'] ?? false)<input type="hidden" name="draft" value="1">@endif
                <button class="rep-btn" type="submit">{{ ($exportPreview['is_draft'] ?? false) ? 'Export Draft Excel' : 'Export Excel' }}</button>
            </form>
            @can('lock', $period)
                <form method="POST" action="{{ route('notaris.repertorium.periods.lock', $period) }}">
                    @csrf
                    <input type="hidden" name="reason" value="Dikunci melalui dashboard repertorium">
                    <button class="rep-btn gold" type="submit">Kunci Periode</button>
                </form>
            @endcan
            @can('unlock', $period)
                <form method="POST" action="{{ route('notaris.repertorium.periods.unlock', $period) }}">
                    @csrf
                    <input name="reason" placeholder="Alasan buka kembali" required>
                    <button class="rep-btn" type="submit">Buka Kembali</button>
                </form>
            @endcan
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

    <section class="rep-card rep-grid">
        <div><small>Jenis</small><h3>{{ $typeLabel }}</h3></div>
        <div><small>Periode</small><h3>{{ $monthNames[$period->month] ?? $period->month }} {{ $period->year }}</h3></div>
        <div><small>Status</small><h3>{{ $statusLabels[$period->status] ?? $period->status }}</h3></div>
        <div><small>Jumlah Entry</small><h3>{{ $period->entries()->count() }} @if($period->isNihil())<span class="rep-badge nihil">NIHIL</span>@endif</h3></div>
    </section>

    <section class="rep-card">
        <h2>Validasi Data Export</h2>
        <table class="rep-table">
            <thead><tr><th>Pemeriksaan</th><th>Status</th><th>Keterangan</th></tr></thead>
            <tbody>
            @foreach(($exportPreview['validation_report'] ?? []) as $check)
                <tr>
                    <td>{{ $check['check'] }}</td>
                    <td><span class="rep-badge {{ $check['status'] }}">{{ strtoupper($check['status']) }}</span></td>
                    <td>{{ $check['message'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    @can('create', [App\Models\DeedNumbering::class, $period])
        <section class="rep-card">
            <h2>Tambah Entry</h2>
            <form class="rep-form" method="POST" action="{{ route('admin.repertorium.entries.store', $period) }}">
                @csrf
                <label>Nomor Urut
                    <input type="number" name="sequence_number" min="1" placeholder="Otomatis jika kosong">
                </label>
                <label>Nomor Bulanan
                    <input name="monthly_number" placeholder="Otomatis jika kosong">
                </label>
                <label>Nomor Akta/Register
                    <input name="deed_number" @required($needs('deed_number')) placeholder="Otomatis jika kosong">
                </label>
                <label>Tanggal Entry
                    <input type="date" name="entry_date" value="{{ now()->toDateString() }}" required>
                </label>
                <label>Pengajuan Terkait
                    <select name="application_id">
                        <option value="">Manual / tanpa pengajuan</option>
                        @foreach($applications as $application)
                            <option value="{{ $application->id }}">{{ $application->file_number }} · {{ $application->applicant_name ?? $application->tracking_code }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Judul/Jenis Surat
                    <input name="document_title" @required($needs('document_title'))>
                </label>
                <label class="full">Nama Pihak / Penghadap
                    <textarea name="party_names[]" @required($needs('party_names')) placeholder="Isi satu atau beberapa nama pihak penting"></textarea>
                </label>
                <label>Penandatangan
                    <input name="party_primary" @required($needs('signer_name'))>
                </label>
                <label>Tanggal Surat
                    <input type="date" name="letter_date" @required($needs('letter_date'))>
                </label>
                <label>Tanggal Daftar
                    <input type="date" name="registered_date" @required($needs('registered_date'))>
                </label>
                <label>Pihak Ditagih
                    <input name="protested_to" @required($needs('protested_to'))>
                </label>
                <label>Pihak Penagih
                    <input name="protester" @required($needs('protester'))>
                </label>
                <label>Tanggal Instrumen
                    <input type="date" name="instrument_date" @required($needs('instrument_date'))>
                </label>
                <label>Tanggal Jatuh Tempo
                    <input type="date" name="due_date" @required($needs('due_date'))>
                </label>
                <label>Jenis Akta PPAT
                    <input name="ppat_deed_type" @required($needs('ppat_deed_type'))>
                </label>
                <label class="full">Ringkasan Objek
                    <textarea name="object_summary" @required($needs('object_summary'))></textarea>
                </label>
                <label class="full">Ringkasan Transaksi
                    <textarea name="transaction_summary"></textarea>
                </label>
                <label class="full">Keterangan
                    <textarea name="remarks"></textarea>
                </label>
                <button class="rep-btn gold" type="submit">Simpan Entry</button>
            </form>
            @if($type === 'ppat')
                <small>Field Repertorium PPAT perlu validasi akhir oleh Notaris/PPAT sebelum format cetak final.</small>
            @endif
        </section>
    @endcan

    <section class="rep-card">
        <h2>Daftar Entry</h2>
        <table class="rep-table">
            <thead>
            <tr>
                <th>No Urut</th>
                <th>No Bulanan</th>
                <th>No Akta/Register</th>
                <th>Tanggal</th>
                <th>Judul</th>
                <th>Pihak</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            @forelse($entries as $entry)
                <tr>
                    <td>{{ $entry->sequence_number ?? $entry->serial_number }}</td>
                    <td>{{ $entry->monthly_number ?? '-' }}</td>
                    <td>{{ $entry->deed_number }}</td>
                    <td>{{ optional($entry->entry_date ?? $entry->deed_date)->format('d/m/Y') }}</td>
                    <td>{{ $entry->document_title ?? $entry->deed_title }}</td>
                    <td>{{ collect($entry->party_names ?: [$entry->party_primary, $entry->party_secondary])->filter()->implode(', ') }}</td>
                    <td><span class="rep-badge {{ $entry->status }}">{{ $entryStatusLabels[$entry->status] ?? $entry->status }}</span></td>
                    <td>
                        <div class="rep-entry-actions">
                            @can('delete', $entry)
                                <form method="POST" action="{{ route('admin.repertorium.entries.destroy', $entry) }}">
                                    @csrf
                                    @method('DELETE')
                                    <input name="reason" placeholder="Alasan batal" required>
                                    <button class="rep-btn danger" type="submit">Void</button>
                                </form>
                            @else
                                <small>Read-only</small>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">NIHIL. Periode ini belum memiliki entry repertorium.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $entries->links() }}
    </section>

    <section class="rep-card">
        <h2>Histori Export</h2>
        <table class="rep-table">
            <thead>
            <tr>
                <th>Waktu</th>
                <th>Format</th>
                <th>Draft/Final</th>
                <th>Template</th>
                <th>Pembuat</th>
                <th>Ukuran</th>
                <th>Download</th>
            </tr>
            </thead>
            <tbody>
            @forelse($exports as $export)
                <tr>
                    <td>{{ $export->generated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ strtoupper($export->format) }}</td>
                    <td>{{ $export->is_draft ? 'Draft' : 'Final' }}</td>
                    <td>{{ $export->template_version }}</td>
                    <td>{{ $export->generatedBy?->name ?? '-' }}</td>
                    <td>{{ number_format($export->file_size / 1024, 1) }} KB</td>
                    <td><a class="rep-btn light" href="{{ route('admin.repertorium.exports.download', $export) }}">Download</a></td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada histori export.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
