@php
    $formatDate = fn ($date) => $date ? \Carbon\Carbon::parse($date)->translatedFormat('d F Y') : '-';
    $formatDateTime = fn ($date) => $date ? \Carbon\Carbon::parse($date)->translatedFormat('d F Y, H:i') : '-';
    $formatTime = fn ($time) => $time ? \Carbon\Carbon::parse($time)->format('H:i') . ' WITA' : '-';
    $serviceName = $application->officeService?->name ?? $application->service_code ?? 'Layanan belum dipilih';
    $statusText = $statusLabels[$application->status] ?? $application->status ?? '-';
    $badgeClass = fn ($status) => match ($status) {
        'completed', 'done', 'approved', 'verified' => 'green',
        'rejected', 'cancelled' => 'red',
        'waiting_client', 'waiting_document', 'need_document' => 'amber',
        default => 'blue',
    };
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Pengajuan {{ $application->file_number }}</title>
    <style>
        :root { --navy:#0b2f59; --gold:#bd8617; --muted:#64748b; --line:#dce5f1; --bg:#f6f8fb; --card:#fff; --green:#0f9f5f; --red:#b42318; --blue:#0b5bd3; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: Arial, sans-serif; color:#10233f; background:var(--bg); }
        main { max-width:1100px; margin:0 auto; padding:26px 16px 42px; }
        a { color:var(--blue); font-weight:700; text-decoration:none; }
        .top { display:flex; justify-content:space-between; gap:16px; align-items:flex-start; margin-bottom:16px; }
        .top p { margin:0 0 6px; color:var(--gold); font-size:12px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; }
        .top h1 { margin:0; color:var(--navy); font-size:28px; line-height:1.15; }
        .top small { display:block; margin-top:7px; color:var(--muted); }
        .back { display:inline-flex; align-items:center; min-height:38px; padding:0 13px; border:1px solid var(--line); border-radius:8px; background:#fff; color:var(--navy); }
        .grid { display:grid; grid-template-columns:minmax(0,1fr) 330px; gap:16px; align-items:start; }
        .stack { display:grid; gap:16px; }
        .card { background:var(--card); border:1px solid var(--line); border-radius:12px; padding:18px; box-shadow:0 16px 34px rgba(15,35,69,.06); }
        .card h2 { margin:0 0 14px; color:var(--navy); font-size:18px; }
        .summary, .data { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:11px; }
        .item { border:1px solid #edf1f7; border-radius:10px; padding:12px; background:#fbfcff; }
        .item span, .row span { display:block; margin-bottom:4px; color:var(--muted); font-size:12px; font-weight:700; }
        .item strong, .row strong { display:block; overflow-wrap:anywhere; font-size:14px; }
        .badge { display:inline-flex; align-items:center; min-height:25px; padding:0 9px; border-radius:999px; background:#eaf2ff; color:var(--blue); font-size:12px; font-weight:800; white-space:nowrap; }
        .badge.green { background:#e8f8ef; color:var(--green); }
        .badge.amber { background:#fff4db; color:#a96500; }
        .badge.red { background:#fff0f0; color:var(--red); }
        .list { display:grid; gap:10px; }
        .list article { border:1px solid #e3eaf4; border-radius:10px; padding:14px; background:#fff; }
        .list header { display:flex; justify-content:space-between; gap:10px; align-items:flex-start; margin-bottom:10px; }
        .list h3 { margin:0; font-size:15px; color:#10233f; }
        .fields { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px 14px; }
        .note { border-radius:10px; padding:13px; background:#fff8ea; border:1px solid #f2deb8; color:#4f3b14; line-height:1.55; }
        .empty { margin:0; color:var(--muted); font-size:14px; }
        .actions { display:flex; flex-wrap:wrap; gap:9px; margin-top:12px; }
        .button { display:inline-flex; justify-content:center; align-items:center; min-height:36px; padding:0 12px; border:0; border-radius:8px; background:var(--navy); color:#fff; font-weight:800; }
        @media (max-width:860px) { .grid, .summary, .data, .fields { grid-template-columns:1fr; } .top { display:grid; } }
    </style>
</head>
<body>
<main>
    <div class="top">
        <div>
            <p>Detail Pengajuan</p>
            <h1>{{ $application->file_number }}</h1>
            <small>Ringkasan aman untuk memantau berkas dan tindakan berikutnya.</small>
        </div>
        <a class="back" href="{{ route('user.dashboard', ['open' => 'applications']) }}">Kembali ke Dashboard</a>
    </div>

    <div class="grid">
        <div class="stack">
            <section class="card">
                <h2>Ringkasan Berkas</h2>
                <div class="summary">
                    <div class="item"><span>Nomor Registrasi</span><strong>{{ $application->file_number }}</strong></div>
                    <div class="item"><span>Kode Tracking</span><strong>{{ $application->tracking_code }}</strong></div>
                    <div class="item"><span>Jenis Layanan</span><strong>{{ $serviceName }}</strong></div>
                    <div class="item"><span>Status Resmi</span><strong><span class="badge {{ $badgeClass($application->status) }}">{{ $statusText }}</span></strong></div>
                    <div class="item"><span>Tanggal Pengajuan</span><strong>{{ $formatDate($application->submitted_at ?? $application->created_at) }}</strong></div>
                    <div class="item"><span>Nama Pemohon</span><strong>{{ $application->applicant_name ?? auth()->user()->name }}</strong></div>
                </div>
            </section>

            <section class="card">
                <h2>Timeline Progress</h2>
                <div class="list">
                    @forelse($application->progressSteps as $step)
                        <article>
                            <header>
                                <h3>{{ $step->position }}. {{ $step->title }}</h3>
                                <span class="badge {{ $badgeClass($step->status) }}">{{ $progressLabels[$step->status] ?? $step->status }}</span>
                            </header>
                            <div class="fields">
                                <div class="row"><span>Update</span><strong>{{ $formatDateTime($step->finished_at ?? $step->started_at ?? $step->created_at) }}</strong></div>
                                <div class="row"><span>Catatan Publik</span><strong>{{ $step->public_note ?? 'Belum ada catatan publik.' }}</strong></div>
                            </div>
                        </article>
                    @empty
                        <p class="empty">Timeline belum tersedia.</p>
                    @endforelse
                </div>
            </section>

            <section class="card">
                <h2>Dokumen Tambahan</h2>
                <div class="list">
                    @forelse($application->documentRequests as $request)
                        <article>
                            <header>
                                <h3>{{ $request->document_name }}</h3>
                                <span class="badge {{ $badgeClass($request->status) }}">{{ $documentStatusLabels[$request->status] ?? str($request->status)->replace('_', ' ')->title() }}</span>
                            </header>
                            <div class="fields">
                                <div class="row"><span>Instruksi</span><strong>{{ $request->client_instruction ?? $request->note ?? '-' }}</strong></div>
                                <div class="row"><span>Batas Waktu</span><strong>{{ $formatDate($request->due_date) }}</strong></div>
                                <div class="row"><span>Alasan Penolakan</span><strong>{{ $request->rejection_reason ?? '-' }}</strong></div>
                                <div class="row"><span>Dokumen Terbaru</span><strong>{{ $request->applicationDocument?->original_name ?? 'Belum diunggah' }}</strong></div>
                            </div>
                        </article>
                    @empty
                        <p class="empty">Belum ada permintaan dokumen tambahan.</p>
                    @endforelse
                </div>
            </section>

            <section class="card">
                <h2>Dokumen Pengajuan</h2>
                <div class="list">
                    @forelse($application->applicationDocuments as $document)
                        <article>
                            <header>
                                <h3>{{ $document->document_name }}</h3>
                                <span class="badge {{ $badgeClass($document->status) }}">{{ $documentStatusLabels[$document->status] ?? $document->status }}</span>
                            </header>
                            <div class="fields">
                                <div class="row"><span>Nama File</span><strong>{{ $document->original_name ?? '-' }}</strong></div>
                                <div class="row"><span>Status Verifikasi</span><strong>{{ $document->note ?? '-' }}</strong></div>
                            </div>
                            @if($document->file_path)
                                <div class="actions">
                                    <a class="button" href="{{ route('documents.preview', $document) }}" target="_blank" rel="noopener">Preview</a>
                                    <a class="button" href="{{ route('documents.download', $document) }}">Download</a>
                                </div>
                            @endif
                        </article>
                    @empty
                        <p class="empty">Belum ada dokumen pengajuan.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="stack">
            <section class="card">
                <h2>Catatan Publik</h2>
                <div class="note">{{ $latestPublicNote ?: 'Belum ada catatan publik terbaru.' }}</div>
            </section>

            <section class="card">
                <h2>Langkah Berikutnya</h2>
                <div class="note">
                    @if($application->status === 'waiting_client')
                        Silakan lengkapi dokumen atau konfirmasi tindakan yang diminta oleh kantor.
                    @elseif($application->status === 'completed')
                        Berkas selesai. Hubungi kantor untuk pengambilan dokumen bila diperlukan.
                    @else
                        Pantau notifikasi dan tracking. Staff akan memperbarui progress saat ada perubahan.
                    @endif
                </div>
                <div class="actions">
                    <a class="button" href="{{ route('public.tracking.show', $application->tracking_code) }}">Buka Tracking</a>
                </div>
            </section>

            <section class="card">
                <h2>Appointment</h2>
                <div class="list">
                    @forelse($application->appointments as $appointment)
                        <article>
                            <header>
                                <h3>{{ $appointment->title }}</h3>
                                <span class="badge {{ $badgeClass($appointment->status) }}">{{ $appointmentLabels[$appointment->status] ?? $appointment->status }}</span>
                            </header>
                            <div class="fields">
                                <div class="row"><span>Tanggal</span><strong>{{ $formatDate($appointment->appointment_date) }}</strong></div>
                                <div class="row"><span>Jam</span><strong>{{ $formatTime($appointment->appointment_time) }}</strong></div>
                                <div class="row"><span>Mode</span><strong>{{ str($appointment->mode)->title() }}</strong></div>
                                <div class="row"><span>Catatan</span><strong>{{ $appointment->feedback ?? '-' }}</strong></div>
                            </div>
                        </article>
                    @empty
                        <p class="empty">Belum ada jadwal temu untuk berkas ini.</p>
                    @endforelse
                </div>
            </section>

            <section class="card">
                <h2>Notifikasi Terkait</h2>
                <div class="list">
                    @forelse($relatedNotifications as $notification)
                        <article>
                            <h3>{{ $notification->title }}</h3>
                            <p class="empty">{{ $notification->message }}</p>
                            <small>{{ $formatDateTime($notification->created_at) }}</small>
                        </article>
                    @empty
                        <p class="empty">Belum ada notifikasi khusus untuk berkas ini.</p>
                    @endforelse
                </div>
            </section>

            <section class="card">
                <h2>Data Objek / Transaksi</h2>
                @if($transactionRows)
                    <div class="data">
                        @foreach($transactionRows as $row)
                            <div class="item"><span>{{ $row['label'] }}</span><strong>{{ $row['value'] }}</strong></div>
                        @endforeach
                    </div>
                @else
                    <p class="empty">Belum ada data objek/transaksi tersimpan.</p>
                @endif
            </section>
        </aside>
    </div>
</main>
</body>
</html>
