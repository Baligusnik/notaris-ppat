@php
    $user = auth()->user();
    $fullName = $user?->name ?: 'Klien';
    $shortName = collect(explode(' ', trim($fullName)))->filter()->take(2)->implode(' ') ?: $fullName;
    $clientCode = 'USR-' . now()->format('Y') . '-' . str_pad((string) ($user?->id ?? 0), 4, '0', STR_PAD_LEFT);
    $authUserProfile = [
        'fullName' => $fullName,
        'shortName' => $shortName,
        'email' => $user?->email,
        'phone' => $user?->phone,
        'clientCode' => $clientCode,
    ];
    $statusLabels = [
        'submitted' => 'Diajukan',
        'in_process' => 'Sedang Diproses',
        'waiting_document' => 'Menunggu Tindakan Anda',
        'waiting_client' => 'Menunggu Tindakan Anda',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];
    $statusClasses = [
        'submitted' => 'neutral',
        'in_process' => 'processing',
        'waiting_document' => 'waiting',
        'waiting_client' => 'waiting',
        'completed' => 'done',
        'cancelled' => 'danger',
    ];
    $appointmentLabels = [
        'requested' => 'Menunggu Konfirmasi',
        'pending' => 'Menunggu Konfirmasi',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'rescheduled' => 'Dijadwalkan Ulang',
        'alternative_proposed' => 'Jadwal Alternatif Diajukan',
        'cancelled' => 'Dibatalkan',
    ];
    $documentRequestLabels = [
        'requested' => 'Belum Diunggah',
        'pending' => 'Belum Diunggah',
        'uploaded' => 'Menunggu Verifikasi',
        'verified' => 'Diterima',
        'approved' => 'Diterima',
        'rejected' => 'Perlu Diperbaiki',
        'cancelled' => 'Dibatalkan',
    ];
    $documentRequestClasses = [
        'requested' => 'waiting',
        'pending' => 'waiting',
        'uploaded' => 'processing',
        'verified' => 'done',
        'approved' => 'done',
        'rejected' => 'danger',
        'cancelled' => 'neutral',
    ];
    $formatDate = fn ($date) => $date ? \Carbon\Carbon::parse($date)->translatedFormat('d F Y') : '-';
    $formatTime = fn ($time) => $time ? \Carbon\Carbon::parse($time)->format('H:i') . ' WITA' : '-';
@endphp
<!DOCTYPE html>
<html lang="id" data-user-theme="light" data-user-lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Klien - Kantor Notaris/PPAT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/user-dashboard.css') }}?v={{ filemtime(public_path('css/user-dashboard.css')) }}">
</head>
<body>
<header class="client-header">
    <div class="client-brand"><div class="client-brand-logos"><img src="{{ asset('images/garuda_logo.png') }}" alt="Garuda"><img src="{{ asset('images/logo-ini-1.jpg') }}" alt="INI"><img src="{{ asset('images/PPAT.png') }}" alt="PPAT"></div><div><small>KANTOR NOTARIS/PPAT</small><strong>NI LUH PUTU SURYA MIRA YANTI, SH., M.Kn.</strong></div></div>
    <nav class="client-public-links"><a href="{{ route('public.home') }}">Beranda</a><a href="{{ route('public.home') }}#layanan">Layanan</a><a href="{{ route('public.home') }}#tracking">Tracking</a><a href="{{ route('public.home') }}#kontak">Kontak</a></nav>
    <div class="client-header-actions"><div class="notification-popover-wrap"><button class="icon-button" data-notification-toggle aria-label="Notifikasi" aria-expanded="false"><span class="bell-icon"></span><b @if($notifications->isEmpty()) hidden @endif>{{ $notifications->count() }}</b></button><section class="notification-popover" data-notification-popover aria-hidden="true"><header><div><strong>Notifikasi</strong><small>{{ $notifications->count() }} informasi terbaru</small></div><button type="button" data-mark-notifications-read>Tandai dibaca</button></header><div class="notification-popover-list">@forelse($notifications as $notification)<button type="button" data-notification-item="{{ $notification['section'] }}"><i class="{{ $notification['color'] }}"></i><span><strong>{{ $notification['title'] }}</strong><small>{{ $notification['description'] }}</small><time>{{ $notification['time'] }}</time></span></button>@empty <div class="empty-state small-empty"><strong>Belum ada notifikasi.</strong><p>Update dari kantor akan muncul di sini.</p></div> @endforelse</div><footer><button type="button" data-open-all-notifications>Lihat Semua Notifikasi</button></footer></section></div><button class="profile-button" type="button" data-open-profile><span data-profile-initials></span><div><strong data-profile-short-name>{{ $shortName }}</strong><small>Klien</small></div></button><button class="mobile-menu-button" data-sidebar-toggle aria-label="Buka menu"><span></span><span></span><span></span></button></div>
</header>
<div class="client-layout">
<aside class="client-sidebar" id="clientSidebar"><div class="sidebar-user"><span data-profile-initials></span><div><strong data-profile-full-name>{{ $fullName }}</strong><small data-client-code>{{ $clientCode }}</small></div></div><nav class="sidebar-nav" aria-label="Navigasi dashboard"><button class="active" data-section="dashboard"><img src="{{ asset('images/nav-icons/profil.svg') }}" alt=""><span>Dashboard</span></button><button data-section="applications"><img src="{{ asset('images/nav-icons/berkas.svg') }}" alt=""><span>Pengajuan Saya</span>@if($stats['total'] > 0)<b>{{ $stats['total'] }}</b>@endif</button><button data-section="documents"><img src="{{ asset('images/nav-icons/pendaftaran.svg') }}" alt=""><span>Upload Dokumen</span>@if($stats['waitingDocuments'] > 0)<b>{{ $stats['waitingDocuments'] }}</b>@endif</button><button data-section="appointments"><img src="{{ asset('images/nav-icons/kontak.svg') }}" alt=""><span>Jadwal Temu</span>@if($stats['upcomingAppointments'] > 0)<b>{{ $stats['upcomingAppointments'] }}</b>@endif</button><button data-section="settings"><img src="{{ asset('images/nav-icons/layanan.svg') }}" alt=""><span>Pengaturan</span></button></nav><button class="sidebar-logout" data-logout>Keluar</button></aside>
<main class="client-main">
<section class="dashboard-section active" data-dashboard-section="dashboard"><div class="page-heading"><div><p>RINGKASAN AKUN</p><h1>Halo, {{ $shortName }}</h1><span>Pantau pengajuan, dokumen, dan jadwal Anda dalam satu tempat.</span></div><button class="primary-action" data-open-section="new-application">+ Buat Pengajuan</button></div><div class="stats-grid"><article><i class="navy"><img src="{{ asset('images/dashboard-icons/applications.svg') }}" alt=""></i><div><small>Total Pengajuan</small><strong>{{ $stats['total'] }}</strong><p>Data dari database</p></div></article><article><i class="blue"><img src="{{ asset('images/dashboard-icons/process.svg') }}" alt=""></i><div><small>Sedang Diproses</small><strong>{{ $stats['inProcess'] }}</strong><p>Berkas berjalan</p></div></article><article><i class="green"><img src="{{ asset('images/dashboard-icons/done.svg') }}" alt=""></i><div><small>Selesai</small><strong>{{ $stats['completed'] }}</strong><p>Siap/selesai</p></div></article><article><i class="amber"><img src="{{ asset('images/dashboard-icons/document-alert.svg') }}" alt=""></i><div><small>Menunggu Dokumen</small><strong>{{ $stats['waitingDocuments'] }}</strong><p>Perlu tindakan</p></div></article><article><i class="purple"><img src="{{ asset('images/dashboard-icons/calendar.svg') }}" alt=""></i><div><small>Jadwal Mendatang</small><strong>{{ $stats['upcomingAppointments'] }}</strong><p>{{ $upcomingAppointment ? $formatDate($upcomingAppointment->appointment_date) : 'Belum ada' }}</p></div></article></div><div class="dashboard-columns"><section class="panel recent-activity"><header><div><h2>Pengajuan Saya</h2><span>Ringkasan pengajuan yang perlu Anda pantau</span></div><button data-open-section="applications">Lihat Semua</button></header><div class="activity-list">@forelse($applications->take(5) as $application)<article><i class="{{ match($application->status){'completed'=>'green','waiting_document','waiting_client'=>'amber','cancelled'=>'red',default=>'blue'} }}"></i><div><strong>{{ $application->file_number }} Â· {{ $application->service_name ?? 'Layanan belum dipilih' }}</strong><p>{{ $statusLabels[$application->status] ?? $application->status }}</p><time>Diperbarui {{ $application->updated_at ? \Carbon\Carbon::parse($application->updated_at)->diffForHumans() : '-' }}</time></div></article>@empty <div class="empty-state"><strong>Belum ada pengajuan.</strong><p>Klik tombol Buat Pengajuan untuk mendaftarkan berkas pertama Anda.</p></div> @endforelse</div></section><section class="panel upcoming-card"><h2>Jadwal Terdekat</h2>@if($upcomingAppointment)<div class="date-tile"><strong>{{ \Carbon\Carbon::parse($upcomingAppointment->appointment_date)->format('d') }}</strong><span>{{ strtoupper(\Carbon\Carbon::parse($upcomingAppointment->appointment_date)->translatedFormat('M')) }}<br>{{ \Carbon\Carbon::parse($upcomingAppointment->appointment_date)->format('Y') }}</span></div><h3>{{ $upcomingAppointment->title }}</h3><p>{{ $formatDate($upcomingAppointment->appointment_date) }}, {{ $formatTime($upcomingAppointment->appointment_time) }}</p><span>{{ $appointmentLabels[$upcomingAppointment->status] ?? $upcomingAppointment->status }}</span><button data-open-section="appointments">Lihat Jadwal</button>@else <div class="empty-state"><strong>Belum ada jadwal.</strong><p>Jadwal yang disetujui kantor akan tampil di sini.</p></div>@endif</section></div></section>

<section class="dashboard-section" data-dashboard-section="applications"><div class="page-heading"><div><p>MONITORING BERKAS</p><h1>Pengajuan Saya</h1><span>Pantau seluruh pengajuan dan progres penyelesaiannya.</span></div><button class="primary-action" data-open-section="new-application">+ Buat Pengajuan</button></div><div class="filter-bar"><input type="search" placeholder="Cari nomor registrasi atau layanan"><select><option>Semua Status</option><option>Diproses</option><option>Selesai</option><option>Menunggu Dokumen</option></select></div><div class="application-list">@forelse($applications as $application)<article class="application-card"><header><div><small>{{ $application->file_number }}</small><h3>{{ $application->service_name ?? 'Layanan belum dipilih' }}</h3></div><span class="status-badge {{ $statusClasses[$application->status] ?? 'neutral' }}">{{ $statusLabels[$application->status] ?? $application->status }}</span></header><div class="application-meta"><span>Tanggal Pengajuan<strong>{{ $formatDate($application->submitted_at ?? $application->created_at) }}</strong></span><span>Kode Tracking<strong>{{ $application->tracking_code }}</strong></span><span>Selesai<strong>{{ $application->completed_at ? $formatDate($application->completed_at) : '-' }}</strong></span>@if(! empty($application->latest_public_note))<span>Catatan Terbaru<strong>{{ $application->latest_public_note }}</strong></span>@endif</div><footer><button type="button" disabled>Detail dari database</button><button class="primary" type="button" disabled>{{ $application->tracking_code }}</button></footer></article>@empty <div class="empty-state wide"><strong>Belum ada pengajuan berkas.</strong><p>Data akan muncul setelah pengajuan tersimpan ke database.</p></div> @endforelse</div></section>

<section class="dashboard-section" data-dashboard-section="new-application"><div class="page-heading"><div><p>FORM DINAMIS</p><h1>Buat Pengajuan</h1><span>Pilih layanan dan lengkapi data secara bertahap.</span></div></div><div class="wizard-shell"><div class="wizard-progress"><button class="active"><b>1</b><span>Layanan</span></button><button><b>2</b><span>Para Pihak</span></button><button><b>3</b><span>Data Objek</span></button><button><b>4</b><span>Dokumen</span></button><button><b>5</b><span>Review</span></button></div><form id="clientApplicationForm" method="POST" action="{{ route('user.applications.store') }}" enctype="multipart/form-data">@csrf<input type="hidden" name="service_category" id="clientServiceCategory" value="ppat"><div class="wizard-page active" data-wizard-page="1"><h2>Pilih Jenis Layanan</h2><div class="service-tabs"><button type="button" class="active" data-service-tab="ppat">PPAT</button><button type="button" data-service-tab="notary">Notaris</button></div><div class="service-choice-grid" data-service-list></div></div><div class="wizard-page" data-wizard-page="2"><h2>Konfigurasi Para Pihak</h2><div id="partyConfiguration" class="dynamic-form-grid"></div></div><div class="wizard-page" data-wizard-page="3"><h2>Data Objek</h2><div id="objectConfiguration" class="dynamic-form-grid"></div></div><div class="wizard-page" data-wizard-page="4"><h2>Upload Dokumen Wajib</h2><p>Format PDF/JPG/PNG, maksimal 2 MB.</p><div id="requiredDocuments" class="document-upload-grid"></div></div><div class="wizard-page" data-wizard-page="5"><h2>Review & Submit</h2><div id="applicationReview" class="review-card"></div><label class="agreement"><input type="checkbox" name="agreement" value="1" required> Data yang diisi sudah benar.</label></div><div class="wizard-actions"><button type="button" data-wizard-prev>Sebelumnya</button><button type="button" class="primary-action" data-wizard-next>Selanjutnya</button><button type="submit" class="primary-action" data-wizard-submit hidden>Kirim Pengajuan</button></div></form></div></section>

<section class="dashboard-section" data-dashboard-section="documents">
    <div class="page-heading">
        <div>
            <p>DOKUMEN TAMBAHAN</p>
            <h1>Upload Dokumen</h1>
            <span>Unggah dokumen yang diminta oleh admin atau notaris.</span>
        </div>
    </div>
    <div class="request-list">
        @forelse($documentRequests as $document)
            @php
                $documentStatusLabel = $documentRequestLabels[$document->status] ?? ucfirst(str_replace('_', ' ', $document->status));
                $documentStatusClass = $documentRequestClasses[$document->status] ?? 'neutral';
                $canUploadRequestedDocument = in_array($document->status, ['pending', 'requested', 'rejected'], true);
            @endphp
            <article>
                <i>{{ strtoupper(pathinfo($document->document_name, PATHINFO_EXTENSION) ?: 'DOC') }}</i>
                <div>
                    <span class="status-badge {{ $documentStatusClass }}">{{ $documentStatusLabel }}</span>
                    <h3>{{ $document->document_name }}</h3>
                    <p>{{ $document->client_instruction ?: $document->note ?: 'Tidak ada instruksi tambahan.' }}</p>
                    @if($document->status === 'rejected' && filled($document->rejection_reason))
                        <p><strong>Alasan penolakan:</strong> {{ $document->rejection_reason }}</p>
                    @endif
                    <small>
                        {{ $document->file_number }}
                        @if($document->service_name) · {{ $document->service_name }} @endif
                        · Diminta {{ $formatDate($document->requested_at ?? $document->created_at) }}
                        @if($document->due_date) · Batas {{ $formatDate($document->due_date) }} @endif
                    </small>
                </div>
                <footer>
                    @if($canUploadRequestedDocument)
                        <form method="POST" action="{{ route('user.document-requests.upload', $document->id) }}" enctype="multipart/form-data">
                            @csrf
                            <label>
                                {{ $document->status === 'rejected' ? 'Upload Ulang' : 'Upload Dokumen' }}
                                <input type="file" name="document_file" accept=".pdf,.jpg,.jpeg,.png" required>
                            </label>
                            <button type="submit">{{ $document->status === 'rejected' ? 'Kirim Ulang' : 'Kirim' }}</button>
                        </form>
                    @else
                        <span>{{ $documentStatusLabel }}</span>
                    @endif

                    @if($document->application_document_id)
                        <a href="{{ route('documents.preview', $document->application_document_id) }}" target="_blank" rel="noopener">Lihat Dokumen</a>
                        <a href="{{ route('documents.download', $document->application_document_id) }}">Download</a>
                    @endif
                </footer>
            </article>
        @empty
            <div class="empty-state wide">
                <strong>Belum ada permintaan dokumen.</strong>
                <p>Jika admin meminta kelengkapan berkas, daftarnya akan muncul di sini.</p>
            </div>
        @endforelse
    </div>
</section>

<section class="dashboard-section" data-dashboard-section="appointments"><div class="page-heading"><div><p>AGENDA KLIEN</p><h1>Jadwal Temu Notaris</h1><span>Kelola jadwal konsultasi, klarifikasi, dan penandatanganan.</span></div><button class="primary-action" data-open-appointment-modal>+ Minta Jadwal</button></div><div class="appointment-list">@forelse($appointments as $appointment)<article><div class="appointment-date"><strong>{{ \Carbon\Carbon::parse($appointment->appointment_date)->format('d') }}</strong><span>{{ strtoupper(\Carbon\Carbon::parse($appointment->appointment_date)->translatedFormat('M Y')) }}</span></div><div><span class="status-badge {{ $appointment->status === 'approved' ? 'done' : (in_array($appointment->status,['pending','requested'],true) ? 'processing' : 'neutral') }}">{{ $appointmentLabels[$appointment->status] ?? $appointment->status }}</span><h3>{{ $appointment->title }}</h3><p>{{ $formatTime($appointment->appointment_time) }} Â· {{ ucfirst($appointment->mode) }}</p><small>{{ $appointment->feedback ?: 'Belum ada catatan dari kantor.' }}</small></div><footer><button>Detail</button></footer></article>@empty <div class="empty-state wide"><strong>Belum ada jadwal temu.</strong><p>Jadwal dari database akan muncul setelah dibuat atau disetujui admin.</p></div> @endforelse</div></section>

<section class="dashboard-section" data-dashboard-section="notifications"><div class="page-heading"><div><p>PUSAT INFORMASI</p><h1>Notifikasi</h1><span>Semua update terkait pengajuan dan jadwal Anda.</span></div><button>Tandai Semua Dibaca</button></div><div class="notification-list">@forelse($notifications as $notification)<article><i class="{{ $notification['color'] }}"></i><div><strong>{{ $notification['title'] }}</strong><p>{{ $notification['description'] }}</p><time>{{ $notification['time'] }}</time></div></article>@empty <div class="empty-state wide"><strong>Belum ada notifikasi.</strong><p>Update dari database akan muncul di sini.</p></div> @endforelse</div></section>

<section class="dashboard-section dashboard-settings-overlay" data-dashboard-section="settings" aria-label="Pengaturan akun"><div class="dashboard-settings-drawer"><header class="dashboard-settings-head"><div class="settings-office-logos"><img src="{{ asset('images/garuda_logo.png') }}" alt="Garuda"><img src="{{ asset('images/logo-ini-1.jpg') }}" alt="INI"><img src="{{ asset('images/PPAT.png') }}" alt="PPAT"></div><div><small>SISTEM AKUN KLIEN</small><h1>Pengaturan</h1></div><button type="button" aria-label="Tutup pengaturan" onclick="document.querySelector('[data-section=dashboard]').click()">&times;</button></header><div class="settings-profile-card"><span data-profile-initials></span><div><strong data-profile-full-name>{{ $fullName }}</strong><small data-client-label>Klien - {{ $clientCode }}</small><button type="button" data-open-profile>Lihat &amp; Ubah Profil</button></div></div><div class="dashboard-settings-group"><label>Pilihan Bahasa</label><div class="settings-choice-grid"><button type="button" class="active" data-dashboard-lang="id">Bahasa Indonesia</button><button type="button" data-dashboard-lang="en">English</button></div></div><div class="dashboard-settings-group"><label>Ukuran Tampilan</label><div class="settings-choice-grid four"><button type="button" data-dashboard-view="auto">Auto</button><button type="button" data-dashboard-view="desktop">Desktop</button><button type="button" data-dashboard-view="tablet">Tablet</button><button type="button" data-dashboard-view="phone">Handphone</button></div></div><div class="dashboard-settings-group"><label>Tema Tampilan</label><div class="settings-choice-grid"><button type="button" class="active" data-dashboard-theme="light">Siang</button><button type="button" data-dashboard-theme="dark">Malam</button></div></div><div class="dashboard-settings-group"><label>Keamanan Akun</label><button class="settings-row"><span>Ubah Password<small>Terakhir diubah 30 hari lalu</small></span><b>&rsaquo;</b></button><button class="settings-row danger"><span>Logout dari Semua Perangkat<small>Keluar dari seluruh sesi aktif</small></span><b>&rsaquo;</b></button></div></div></section>
</main></div>
@if(session('appointment_saved'))<div class="dashboard-flash" data-dashboard-flash>{{ session('appointment_saved') }}</div>@endif
@if(session('application_saved'))<div class="dashboard-flash" data-dashboard-flash>{{ session('application_saved') }}</div>@endif
@if(session('document_message'))<div class="dashboard-flash" data-dashboard-flash>{{ session('document_message') }}</div>@endif
<div class="dashboard-modal" id="appointmentRequestModal" aria-hidden="true"><div class="dashboard-dialog profile-dialog"><button class="modal-close" data-modal-close aria-label="Tutup">&times;</button><div class="profile-edit-hero"><div class="profile-avatar-wrap"><span>JD</span></div><div><p class="eyebrow">JADWAL TEMU</p><h2>Minta Jadwal</h2><p>Pilih waktu temu. Admin akan mengonfirmasi atau memberi alternatif jika jadwal penuh.</p></div></div><form method="POST" action="{{ route('user.appointments.store') }}" class="profile-edit-form" id="appointmentRequestForm">@csrf<section><h3>Detail Jadwal</h3><div class="profile-form-grid"><label class="full">Keperluan<input name="title" value="{{ old('title') }}" placeholder="Contoh: Konsultasi AJB / Penandatanganan" required></label><label>Tanggal<input type="date" name="appointment_date" value="{{ old('appointment_date') }}" min="{{ now()->toDateString() }}" required></label><label>Jam<input type="time" name="appointment_time" value="{{ old('appointment_time') }}" required></label><label>Mode Pertemuan<select name="mode" required><option value="office" @selected(old('mode') === 'office')>Datang ke Kantor</option><option value="online" @selected(old('mode') === 'online')>Online / Video Call</option><option value="phone" @selected(old('mode') === 'phone')>Telepon</option></select></label><label>Berkas Terkait<select name="file_application_id"><option value="">Tidak terkait berkas tertentu</option>@foreach($applications as $application)<option value="{{ $application->id }}" @selected((string) old('file_application_id') === (string) $application->id)>{{ $application->file_number }} - {{ $application->service_name ?? 'Layanan' }}</option>@endforeach</select></label><label class="full">Catatan<textarea name="note" placeholder="Tulis kebutuhan atau keterangan tambahan">{{ old('note') }}</textarea></label></div></section>@if($errors->has('appointment_time') || $errors->has('title') || $errors->has('appointment_date'))<p class="login-error">{{ $errors->first() }}</p>@endif<footer><button type="button" class="secondary-action" data-modal-close>Batal</button><button type="submit" class="primary-action">Kirim Permintaan</button></footer></form></div></div><div class="dashboard-modal profile-edit-modal" id="profileEditModal" aria-hidden="true"><div class="dashboard-dialog profile-dialog"><button class="modal-close" data-modal-close aria-label="Tutup">&times;</button><div class="profile-edit-hero"><div class="profile-avatar-wrap"><span data-profile-initials></span><button type="button" data-change-photo>Ganti Foto</button></div><div><p class="eyebrow">PROFIL KLIEN</p><h2>Edit &amp; Ubah Profil</h2><p>Perbarui identitas akun agar admin kantor lebih mudah menghubungi Anda.</p></div></div><form id="profileEditForm" class="profile-edit-form"><section><h3>Data Pribadi</h3><div class="profile-form-grid"><label>Nama Lengkap<input name="full_name" value="{{ $fullName }}" required></label><label>Nama Panggilan<input name="short_name" value="{{ $shortName }}" required></label><label>Nomor WhatsApp<input name="phone" value="{{ $user?->phone }}" required></label><label>Email Aktif<input type="email" name="email" value="{{ $user?->email }}" required></label><label class="full">Alamat Domisili<textarea name="address"></textarea></label></div></section><section><h3>Identitas &amp; Preferensi</h3><div class="profile-form-grid"><label>NIK / KTP<input name="identity"></label><label>Pekerjaan<input name="job"></label><label>Metode Kontak Utama<select name="contact_method"><option>WhatsApp</option><option>Email</option><option>Telepon</option></select></label><label>Bahasa Notifikasi<select name="notification_lang"><option>Bahasa Indonesia</option><option>English</option></select></label></div></section><section class="profile-security-box"><div><strong>Status Akun</strong><p>Data akun diambil dari database user yang sedang login.</p></div><span>{{ ucfirst($user?->status ?? 'active') }}</span></section><footer><button type="button" class="secondary-action" data-modal-close>Batal</button><button type="submit" class="primary-action">Simpan Profil</button></footer></form></div></div><div class="dashboard-modal" id="applicationDetailModal"><div class="dashboard-dialog"><button class="modal-close" data-modal-close>&times;</button><div id="applicationDetailContent"></div></div></div><div class="dashboard-modal" id="trackingDetailModal"><div class="dashboard-dialog"><button class="modal-close" data-modal-close>&times;</button><div id="trackingDetailContent"></div></div></div><div class="dashboard-modal" id="logoutModal"><div class="dashboard-dialog small-dialog"><h2>Keluar dari akun?</h2><p>Anda perlu masuk kembali untuk membuka dashboard.</p><div><button data-modal-close>Batal</button><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Ya, Keluar</button></form></div></div></div><div class="dashboard-toast"></div>
<script>window.authUserProfile = {!! json_encode($authUserProfile, JSON_UNESCAPED_UNICODE) !!};window.dashboardServices = {!! json_encode(['ppat' => $officeServices['ppat'] ?? [], 'notary' => $officeServices['notary'] ?? []], JSON_UNESCAPED_UNICODE) !!};window.dashboardAppointmentError = @json($errors->any());</script><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="{{ asset('js/user-dashboard.js') }}?v={{ filemtime(public_path('js/user-dashboard.js')) }}" defer></script><script src="{{ asset('js/user-dashboard-i18n.js') }}?v={{ filemtime(public_path('js/user-dashboard-i18n.js')) }}" defer></script>
</body></html>


