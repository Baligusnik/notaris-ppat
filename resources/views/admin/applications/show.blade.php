@php
    $formatDate = fn ($date) => $date ? \Carbon\Carbon::parse($date)->translatedFormat('d F Y') : '-';
    $formatDateTime = fn ($date) => $date ? \Carbon\Carbon::parse($date)->translatedFormat('d F Y, H:i') : '-';
    $formatTime = fn ($time) => $time ? \Carbon\Carbon::parse($time)->format('H:i') . ' WITA' : '-';
    $serviceName = $application->officeService?->name ?? $application->service_code ?? 'Layanan belum dipilih';
    $statusText = $statusLabels[$application->status] ?? $application->status ?? '-';
    $applicantPhone = $application->applicant_phone ?? $application->user?->phone ?? '-';
    $canVerifyDocuments = in_array(auth()->user()?->role, ['admin', 'staff'], true);
    $documentRequestLabels = [
        'requested' => 'Belum Diunggah',
        'pending' => 'Belum Diunggah',
        'uploaded' => 'Menunggu Verifikasi',
        'verified' => 'Diterima',
        'approved' => 'Diterima',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];
    $documentRequestBadge = [
        'requested' => 'amber',
        'pending' => 'amber',
        'uploaded' => 'amber',
        'verified' => 'green',
        'approved' => 'green',
        'rejected' => 'red',
        'cancelled' => 'gray',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Pengajuan {{ $application->file_number }} - Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v={{ filemtime(public_path('css/admin-dashboard.css')) }}">
    <style>
        body { background: #f5f7fb; color: #102345; font-family: "Plus Jakarta Sans", sans-serif; }
        .detail-shell { max-width: 1180px; margin: 0 auto; padding: 28px 18px 46px; }
        .detail-top { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; margin-bottom: 18px; }
        .detail-top p { margin: 0 0 6px; color: #b98516; font-size: 12px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        .detail-top h1 { margin: 0; font-size: 28px; line-height: 1.15; }
        .detail-top small { display: block; margin-top: 8px; color: #64748b; }
        .back-link { display: inline-flex; align-items: center; min-height: 38px; padding: 0 14px; border: 1px solid #d9e1ee; border-radius: 8px; background: #fff; color: #102345; text-decoration: none; font-weight: 700; }
        .detail-grid { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 16px; align-items: start; }
        .detail-card { background: #fff; border: 1px solid #dce4ef; border-radius: 12px; box-shadow: 0 16px 36px rgba(15, 35, 69, .07); padding: 18px; }
        .detail-card h2 { margin: 0 0 14px; font-size: 18px; }
        .summary-grid, .data-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .summary-item, .data-item { border: 1px solid #edf1f7; border-radius: 10px; padding: 12px; background: #fbfcff; }
        .summary-item span, .data-item span, .party-row span, .document-row span, .progress-row span { display: block; color: #64748b; font-size: 12px; font-weight: 700; margin-bottom: 4px; }
        .summary-item strong, .data-item strong { display: block; color: #102345; font-size: 14px; overflow-wrap: anywhere; }
        .section-stack { display: grid; gap: 16px; }
        .party-list, .document-list, .progress-list, .appointment-list { display: grid; gap: 10px; }
        .party-card, .document-card, .progress-card, .appointment-card { border: 1px solid #e3eaf4; border-radius: 10px; padding: 14px; background: #fff; }
        .party-card header, .document-card header, .progress-card header, .appointment-card header { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; margin-bottom: 10px; }
        .party-card h3, .document-card h3, .progress-card h3, .appointment-card h3 { margin: 0; font-size: 15px; }
        .badge { display: inline-flex; align-items: center; min-height: 26px; padding: 0 10px; border-radius: 999px; background: #eaf2ff; color: #0b5bd3; font-size: 12px; font-weight: 800; white-space: nowrap; }
        .badge.green { background: #e8f8ef; color: #0c7a43; }
        .badge.amber { background: #fff4db; color: #b7790c; }
        .badge.red { background: #fff0f0; color: #b42318; }
        .badge.gray { background: #edf1f7; color: #64748b; }
        .party-fields, .document-fields, .progress-fields, .appointment-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 14px; }
        .party-row strong, .document-row strong, .progress-row strong { display: block; color: #102345; font-size: 13px; overflow-wrap: anywhere; }
        .muted-empty { margin: 0; color: #64748b; font-size: 14px; }
        .note-box { border-radius: 10px; padding: 13px; background: #fff8ea; border: 1px solid #f2deb8; color: #4f3b14; line-height: 1.6; }
        .document-link { color: #0b5bd3; font-weight: 800; text-decoration: none; }
        .document-actions { display: grid; gap: 8px; margin-top: 12px; padding-top: 12px; border-top: 1px solid #edf1f7; }
        .document-actions form { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .document-actions input, .document-actions textarea { flex: 1 1 210px; min-height: 38px; border: 1px solid #d9e1ee; border-radius: 8px; padding: 8px 10px; color: #102345; font: inherit; font-size: 13px; }
        .document-actions textarea { min-height: 72px; resize: vertical; }
        .document-actions button { border: 0; border-radius: 8px; min-height: 38px; padding: 0 12px; background: #0a376c; color: #fff; font-weight: 800; cursor: pointer; }
        .document-actions .danger { background: #b42318; }
        .request-form { display: grid; gap: 10px; }
        .request-form label { display: grid; gap: 6px; color: #64748b; font-size: 12px; font-weight: 800; }
        .request-form input, .request-form textarea { width: 100%; border: 1px solid #d9e1ee; border-radius: 8px; padding: 10px 12px; color: #102345; font: inherit; }
        .request-form textarea { min-height: 76px; resize: vertical; }
        .request-form button { border: 0; border-radius: 8px; padding: 11px 14px; background: #0a376c; color: #fff; font-weight: 800; cursor: pointer; }
        .progress-form { display: grid; gap: 12px; }
        .progress-form label { display: grid; gap: 6px; color: #64748b; font-size: 12px; font-weight: 800; }
        .progress-form label small { color: #7b8798; font-size: 11px; font-weight: 700; line-height: 1.45; }
        .progress-form select, .progress-form textarea { width: 100%; border: 1px solid #d9e1ee; border-radius: 8px; padding: 11px 12px; color: #102345; font: inherit; background: #fff; }
        .progress-form textarea { min-height: 92px; resize: vertical; }
        .progress-form button { border: 0; border-radius: 8px; padding: 12px 16px; background: #0a376c; color: #fff; font-weight: 800; cursor: pointer; }
        .detail-alert { margin: 0 0 16px; border-radius: 10px; padding: 12px 14px; font-size: 14px; font-weight: 700; }
        .detail-alert.success { background: #e8f8ef; border: 1px solid #bce9ce; color: #0c7a43; }
        .detail-alert.error { background: #fff0f0; border: 1px solid #ffc6c6; color: #b42318; }
        @media (max-width: 900px) {
            .detail-grid, .summary-grid, .data-grid, .party-fields, .document-fields, .progress-fields, .appointment-fields { grid-template-columns: 1fr; }
            .detail-top { flex-direction: column; }
        }
    </style>
</head>
<body>
<main class="detail-shell">
    <div class="detail-top">
        <div>
            <p>Detail Pengajuan</p>
            <h1>{{ $application->file_number }}</h1>
            <small>Data ringkas untuk membantu staff/admin/notaris menyiapkan draft akta.</small>
        </div>
        <a class="back-link" href="{{ url()->previous() }}">Kembali</a>
    </div>

    @if(session('admin_message'))
        <div class="detail-alert success">{{ session('admin_message') }}</div>
    @endif

    @if($errors->any())
        <div class="detail-alert error">{{ $errors->first() }}</div>
    @endif

    <div class="detail-grid">
        <div class="section-stack">
            <section class="detail-card">
                <h2>Ringkasan Berkas</h2>
                <div class="summary-grid">
                    <div class="summary-item"><span>Nomor Berkas</span><strong>{{ $application->file_number }}</strong></div>
                    <div class="summary-item"><span>Kode Tracking</span><strong>{{ $application->tracking_code }}</strong></div>
                    <div class="summary-item"><span>Jenis Layanan</span><strong>{{ $serviceName }}</strong></div>
                    <div class="summary-item"><span>Status Saat Ini</span><strong>{{ $statusText }}</strong></div>
                    <div class="summary-item"><span>Tanggal Pengajuan</span><strong>{{ $formatDate($application->submitted_at ?? $application->created_at) }}</strong></div>
                    <div class="summary-item"><span>Nama Pemohon</span><strong>{{ $application->applicant_name ?? $application->user?->name ?? '-' }}</strong></div>
                    <div class="summary-item"><span>Kontak Pemohon</span><strong>{{ $applicantPhone }}</strong></div>
                    <div class="summary-item"><span>Step Saat Ini</span><strong>{{ $application->current_step ?? '-' }}</strong></div>
                </div>
            </section>

            @if(in_array(auth()->user()?->role, ['admin', 'staff'], true))
                <section class="detail-card">
                    <h2>Update Progress</h2>
                    @if($workflowSteps->isNotEmpty())
                        <form class="progress-form" method="POST" action="{{ route('admin.applications.progress.store', $application) }}">
                            @csrf
                            <label>
                                Tahapan Layanan
                                @php($selectedWorkflowStepId = old('service_workflow_step_id'))
                                <select name="service_workflow_step_id" required>
                                    @foreach($workflowSteps as $step)
                                        <option value="{{ $step->id }}" @selected($selectedWorkflowStepId ? (int) $selectedWorkflowStepId === (int) $step->id : (int) $application->current_step === (int) $step->step_number)>
                                            {{ $step->step_number }}. {{ $step->step_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label>
                                Status Tahapan
                                <select name="step_status" required>
                                    <option value="current" @selected(old('step_status') === 'current')>Sedang Diproses</option>
                                    <option value="done" @selected(old('step_status') === 'done')>Selesai untuk Tahap Ini</option>
                                    <option value="need_document" @selected(old('step_status') === 'need_document')>Perlu Dokumen Tambahan</option>
                                    <option value="pending" @selected(old('step_status') === 'pending')>Belum Dimulai</option>
                                    <option value="completed" @selected(old('step_status') === 'completed')>Berkas Selesai</option>
                                    <option value="rejected" @selected(old('step_status') === 'rejected')>Dibatalkan/Ditolak</option>
                                </select>
                            </label>
                            <label>
                                Catatan untuk Client
                                <small>Catatan ini dapat dilihat client dan dapat muncul pada tracking publik.</small>
                                <textarea name="public_note" placeholder="Contoh: Berkas sedang divalidasi, mohon menunggu update berikutnya.">{{ old('public_note') }}</textarea>
                            </label>
                            <label>
                                Catatan Internal <span class="badge gray">Internal</span>
                                <small>Hanya dapat dilihat staff, admin, dan notaris.</small>
                                <textarea name="internal_note" placeholder="Contoh: hasil pemeriksaan internal, koordinasi staff, atau catatan notaris.">{{ old('internal_note') }}</textarea>
                            </label>
                            <button type="submit">Simpan Progress</button>
                        </form>
                    @else
                        <p class="muted-empty">Tahapan workflow belum tersedia untuk service_code pengajuan ini.</p>
                    @endif
                </section>

                <section class="detail-card">
                    <h2>Minta Dokumen Tambahan</h2>
                    <form class="request-form" method="POST" action="{{ route('admin.applications.document-requests.store', $application) }}">
                        @csrf
                        <label>
                            Nama Dokumen
                            <input name="document_name" value="{{ old('document_name') }}" placeholder="Contoh: KTP pihak pertama" required>
                        </label>
                        <label>
                            Instruksi untuk Client
                            <textarea name="client_instruction" placeholder="Instruksi ini dapat dilihat oleh client.">{{ old('client_instruction') }}</textarea>
                        </label>
                        <label>
                            Batas Waktu
                            <input type="date" name="due_date" min="{{ now()->toDateString() }}" value="{{ old('due_date') }}">
                        </label>
                        <label>
                            Catatan Internal
                            <textarea name="internal_note" placeholder="Catatan ini hanya untuk staff/admin/notaris.">{{ old('internal_note') }}</textarea>
                        </label>
                        <button type="submit">Kirim Permintaan</button>
                    </form>
                </section>
            @endif

            <section class="detail-card">
                <h2>Para Pihak</h2>
                <div class="party-list">
                    @forelse($application->applicationParties as $party)
                        <article class="party-card">
                            <header>
                                <h3>{{ str($party->party_role)->replace('_', ' ')->title() }}</h3>
                                <span class="badge">{{ str($party->party_type)->replace('_', ' ')->title() }}</span>
                            </header>
                            <div class="party-fields">
                                <div class="party-row"><span>Nama</span><strong>{{ $party->name ?? '-' }}</strong></div>
                                <div class="party-row"><span>NIK</span><strong>{{ $party->nik ?? '-' }}</strong></div>
                                <div class="party-row"><span>Telepon</span><strong>{{ $party->phone ?? '-' }}</strong></div>
                                <div class="party-row"><span>Alamat</span><strong>{{ $party->address ?? '-' }}</strong></div>
                                <div class="party-row"><span>Status Kawin</span><strong>{{ $party->marital_status ?? '-' }}</strong></div>
                                <div class="party-row"><span>Pasangan</span><strong>{{ $party->spouse_name ?? '-' }}</strong></div>
                                <div class="party-row"><span>Perusahaan</span><strong>{{ $party->company_name ?? '-' }}</strong></div>
                                <div class="party-row"><span>Jabatan</span><strong>{{ $party->position ?? '-' }}</strong></div>
                                @if($party->is_power_of_attorney)
                                    <div class="party-row"><span>Kuasa</span><strong>{{ $party->power_of_attorney_name ?? '-' }}</strong></div>
                                    <div class="party-row"><span>NIK Kuasa</span><strong>{{ $party->power_of_attorney_nik ?? '-' }}</strong></div>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="muted-empty">Belum ada data para pihak untuk pengajuan ini.</p>
                    @endforelse
                </div>
            </section>

            <section class="detail-card">
                <h2>Data Objek / Transaksi</h2>
                @if($transactionRows)
                    <div class="data-grid">
                        @foreach($transactionRows as $row)
                            <div class="data-item">
                                <span>{{ $row['label'] }}</span>
                                <strong>{{ $row['value'] }}</strong>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="muted-empty">Belum ada data objek/transaksi tersimpan.</p>
                @endif
            </section>

            <section class="detail-card">
                <h2>Permintaan Dokumen Tambahan</h2>
                <div class="document-list">
                    @forelse($application->documentRequests as $documentRequest)
                        <article class="document-card">
                            <header>
                                <h3>{{ $documentRequest->document_name }}</h3>
                                <span class="badge {{ $documentRequestBadge[$documentRequest->status] ?? 'gray' }}">{{ $documentRequestLabels[$documentRequest->status] ?? str($documentRequest->status)->replace('_', ' ')->title() }}</span>
                            </header>
                            <div class="document-fields">
                                <div class="document-row"><span>Instruksi untuk Client</span><strong>{{ $documentRequest->client_instruction ?? $documentRequest->note ?? '-' }}</strong></div>
                                <div class="document-row"><span>Catatan Internal</span><strong>{{ $documentRequest->internal_note ?? '-' }}</strong></div>
                                <div class="document-row"><span>Diminta Oleh</span><strong>{{ $documentRequest->requestedBy?->name ?? '-' }}</strong></div>
                                <div class="document-row"><span>Waktu Permintaan</span><strong>{{ $formatDateTime($documentRequest->requested_at ?? $documentRequest->created_at) }}</strong></div>
                                <div class="document-row"><span>Batas Waktu</span><strong>{{ $formatDate($documentRequest->due_date) }}</strong></div>
                                <div class="document-row"><span>Waktu Upload</span><strong>{{ $formatDateTime($documentRequest->uploaded_at) }}</strong></div>
                                <div class="document-row"><span>Diverifikasi Oleh</span><strong>{{ $documentRequest->verifiedBy?->name ?? '-' }}</strong></div>
                                <div class="document-row"><span>Waktu Verifikasi</span><strong>{{ $formatDateTime($documentRequest->verified_at) }}</strong></div>
                                <div class="document-row"><span>Alasan Penolakan untuk Client</span><strong>{{ $documentRequest->rejection_reason ?? '-' }}</strong></div>
                                <div class="document-row">
                                    <span>Dokumen Terbaru</span>
                                    <strong>
                                        @if($documentRequest->applicationDocument?->file_path)
                                            <a class="document-link" href="{{ route('documents.preview', $documentRequest->applicationDocument) }}" target="_blank" rel="noopener">Lihat File</a>
                                            <span> Â· </span>
                                            <a class="document-link" href="{{ route('documents.download', $documentRequest->applicationDocument) }}">Download</a>
                                        @else
                                            Belum diunggah
                                        @endif
                                    </strong>
                                </div>
                            </div>
                            @if($canVerifyDocuments && ! in_array($documentRequest->status, ['approved', 'verified', 'cancelled'], true))
                                <div class="document-actions">
                                    <form method="POST" action="{{ route('admin.document-requests.cancel', $documentRequest) }}">
                                        @csrf
                                        <input type="text" name="internal_note" placeholder="Catatan pembatalan internal (opsional)" value="{{ old('internal_note') }}">
                                        <button class="danger" type="submit">Batalkan Permintaan</button>
                                    </form>
                                </div>
                            @endif
                        </article>
                    @empty
                        <p class="muted-empty">Belum ada permintaan dokumen tambahan.</p>
                    @endforelse
                </div>
            </section>

            <section class="detail-card">
                <h2>Dokumen</h2>
                <div class="document-list">
                    @forelse($application->applicationDocuments as $document)
                        <article class="document-card">
                            <header>
                                <h3>{{ $document->document_name }}</h3>
                                <span class="badge {{ match ($document->status) { 'verified', 'approved' => 'green', 'rejected' => 'red', default => 'amber' } }}">{{ str($document->status)->replace('_', ' ')->title() }}</span>
                            </header>
                            <div class="document-fields">
                                <div class="document-row"><span>Nama File</span><strong>{{ $document->original_name ?? '-' }}</strong></div>
                                <div class="document-row"><span>Tipe</span><strong>{{ $document->document_type ?? $document->mime_type ?? '-' }}</strong></div>
                                <div class="document-row"><span>Ukuran</span><strong>{{ $document->file_size ? number_format($document->file_size / 1024, 1) . ' KB' : '-' }}</strong></div>
                                <div class="document-row"><span>Diunggah Oleh</span><strong>{{ $document->uploadedBy?->name ?? '-' }}</strong></div>
                                <div class="document-row"><span>Diverifikasi Oleh</span><strong>{{ $document->verifiedBy?->name ?? '-' }}</strong></div>
                                <div class="document-row"><span>Waktu Verifikasi</span><strong>{{ $formatDateTime($document->verified_at) }}</strong></div>
                                <div class="document-row"><span>Catatan</span><strong>{{ $document->note ?? '-' }}</strong></div>
                                <div class="document-row">
                                    <span>File</span>
                                    <strong>
                                        @if($document->file_path)
                                            <a class="document-link" href="{{ route('documents.preview', $document) }}" target="_blank" rel="noopener">Lihat File</a>
                                            <span> · </span>
                                            <a class="document-link" href="{{ route('documents.download', $document) }}">Download</a>
                                        @else
                                            -
                                        @endif
                                    </strong>
                                </div>
                            </div>
                            @if($canVerifyDocuments)
                                <div class="document-actions">
                                    <form method="POST" action="{{ route('admin.documents.approve', $document) }}">
                                        @csrf
                                        <input type="text" name="note" placeholder="Catatan verifikasi (opsional)" value="{{ old('note') }}">
                                        <button type="submit">Verifikasi</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.documents.reject', $document) }}">
                                        @csrf
                                        <textarea name="rejection_reason" placeholder="Alasan penolakan untuk client" required>{{ old('rejection_reason') }}</textarea>
                                        <textarea name="internal_note" placeholder="Catatan internal (opsional)">{{ old('internal_note') }}</textarea>
                                        <button class="danger" type="submit">Tolak</button>
                                    </form>
                                </div>
                            @endif
                        </article>
                    @empty
                        <p class="muted-empty">Belum ada dokumen pengajuan.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="section-stack">
            <section class="detail-card">
                <h2>Catatan Staff</h2>
                <div class="note-box">{{ $application->note_for_staff ?: 'Belum ada catatan untuk staff.' }}</div>
            </section>

            <section class="detail-card">
                <h2>Progress</h2>
                <div class="progress-list">
                    @forelse($application->progressSteps as $step)
                        <article class="progress-card">
                            <header>
                                <h3>{{ $step->position }}. {{ $step->title }}</h3>
                                <span class="badge {{ $step->status === 'done' ? 'green' : ($step->status === 'running' ? 'amber' : 'gray') }}">{{ $progressLabels[$step->status] ?? $step->status }}</span>
                            </header>
                            <div class="progress-fields">
                                <div class="progress-row"><span>Mulai</span><strong>{{ $formatDateTime($step->started_at) }}</strong></div>
                                <div class="progress-row"><span>Selesai</span><strong>{{ $formatDateTime($step->finished_at) }}</strong></div>
                                <div class="progress-row"><span>Update Oleh</span><strong>{{ $step->updatedBy?->name ?? '-' }}</strong></div>
                                <div class="progress-row"><span>Catatan untuk Client</span><strong>{{ $step->public_note ?? 'Belum ada catatan publik.' }}</strong></div>
                                <div class="progress-row"><span>Catatan Internal</span><strong>{{ $step->internal_note ?? $step->admin_note ?? 'Belum ada catatan internal.' }}</strong></div>
                            </div>
                        </article>
                    @empty
                        <p class="muted-empty">Belum ada progress tersimpan.</p>
                    @endforelse
                </div>
            </section>

            <section class="detail-card">
                <h2>Jadwal</h2>
                <div class="appointment-list">
                    @forelse($application->appointments as $appointment)
                        <article class="appointment-card">
                            <header>
                                <h3>{{ $appointment->title }}</h3>
                                <span class="badge {{ $appointment->status === 'approved' ? 'green' : 'amber' }}">{{ $appointmentLabels[$appointment->status] ?? $appointment->status }}</span>
                            </header>
                            <div class="appointment-fields">
                                <div class="progress-row"><span>Tanggal</span><strong>{{ $formatDate($appointment->appointment_date) }}</strong></div>
                                <div class="progress-row"><span>Jam</span><strong>{{ $formatTime($appointment->appointment_time) }}</strong></div>
                                <div class="progress-row"><span>Mode</span><strong>{{ str($appointment->mode)->title() }}</strong></div>
                                <div class="progress-row"><span>Disetujui Oleh</span><strong>{{ $appointment->approvedBy?->name ?? '-' }}</strong></div>
                                <div class="progress-row"><span>Catatan</span><strong>{{ $appointment->feedback ?? '-' }}</strong></div>
                            </div>
                        </article>
                    @empty
                        <p class="muted-empty">Belum ada jadwal untuk pengajuan ini.</p>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>
</main>
</body>
</html>
