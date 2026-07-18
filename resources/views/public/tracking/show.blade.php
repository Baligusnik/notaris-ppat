<!DOCTYPE html>
<html lang="id" data-lang="id" data-view="desktop">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Status Berkas {{ $application->tracking_code }} - Kantor Notaris/PPAT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/public-home.css') }}?v={{ filemtime(public_path('css/public-home.css')) }}">
    <style>
        .tracking-show-shell{min-height:62vh}
        .tracking-result-layout{display:grid;grid-template-columns:.85fr 1.15fr;gap:20px;align-items:start}
        .tracking-summary-panel,.tracking-progress-panel{background:#fff;border:1px solid var(--line);border-radius:26px;box-shadow:var(--shadow);padding:24px}
        .tracking-summary-list{display:grid;gap:14px;margin-top:18px}
        .tracking-summary-list div{border:1px solid var(--line);border-radius:16px;padding:13px 14px;background:#fbfaf7}
        .tracking-summary-list small{display:block;color:var(--muted);font-weight:800;margin-bottom:4px}
        .tracking-summary-list strong{color:var(--navy)}
        .tracking-note{margin-top:18px;border:1px solid var(--line);border-radius:16px;background:#f7fbff;padding:15px;line-height:1.7;color:var(--ink)}
        .tracking-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:20px}
        .tracking-show-progress-head{display:flex;justify-content:space-between;gap:14px;align-items:center;margin-bottom:14px}
        .tracking-show-progress-head h3{margin:0;color:var(--navy)}
        .tracking-show-percent{display:flex;align-items:center;gap:10px;color:var(--gold);font-weight:900}
        .tracking-show-percent span{display:block;width:110px;height:6px;border-radius:999px;background:#e8edf5;overflow:hidden}
        .tracking-show-percent i{display:block;height:100%;border-radius:999px;background:var(--gold)}
        .tracking-show-stage-list{display:grid;gap:8px}
        .tracking-show-stage{display:grid;grid-template-columns:42px minmax(0,1fr) auto;gap:12px;align-items:center;position:relative;padding:8px 0}
        .tracking-show-stage b{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;background:#e8edf5;color:#64748b;font-weight:900}
        .tracking-show-stage.done b{background:#12b76a;color:#fff}
        .tracking-show-stage.running b,.tracking-show-stage.waiting b{background:var(--navy);color:#fff;box-shadow:0 0 0 4px rgba(199,154,53,.22)}
        .tracking-show-stage.cancelled b{background:#d92d20;color:#fff}
        .tracking-show-stage.done b span{width:16px;height:9px;border-left:3px solid #fff;border-bottom:3px solid #fff;transform:rotate(-45deg);margin-top:-3px}
        .tracking-show-stage strong{display:block;color:var(--navy);font-size:15px}
        .tracking-show-stage small{display:inline-flex;margin-top:3px;color:#667085;font-weight:800}
        .tracking-show-stage.running small,.tracking-show-stage.waiting small{background:var(--navy);color:var(--gold);border-radius:999px;padding:3px 9px}
        .tracking-show-stage time{color:#667085;font-weight:800;font-size:13px;text-align:right}
        .tracking-empty-progress{color:var(--muted);line-height:1.7}
        @media(max-width:900px){.tracking-result-layout{grid-template-columns:1fr}.tracking-show-stage{grid-template-columns:38px minmax(0,1fr)}.tracking-show-stage time{grid-column:2;text-align:left}.tracking-show-progress-head{align-items:flex-start;flex-direction:column}}
    </style>
</head>
<body>
    <x-public.header />
    <x-public.settings-menu />

    <main id="tracking" class="section tracking-show-shell">
        <div class="section-heading">
            <p>Hasil Tracking</p>
            <h2>Status Berkas</h2>
            <span>Informasi berikut hanya menampilkan status umum berkas dan tidak memuat dokumen pribadi.</span>
        </div>

        <div class="tracking-result-layout">
            <section class="tracking-summary-panel">
                <span class="status-pill {{ in_array($application->status, ['waiting_document', 'waiting_client'], true) ? 'waiting' : (in_array($application->status, ['cancelled', 'rejected'], true) ? 'cancelled' : 'running') }}">
                    {{ $statusLabels[$application->status] ?? $application->status }}
                </span>

                <div class="tracking-summary-list">
                    <div>
                        <small>Nomor Registrasi</small>
                        <strong>{{ $application->file_number }}</strong>
                    </div>
                    <div>
                        <small>Kode Tracking</small>
                        <strong>{{ $application->tracking_code }}</strong>
                    </div>
                    <div>
                        <small>Layanan</small>
                        <strong>{{ $application->officeService?->name ?? 'Layanan belum dipilih' }}</strong>
                    </div>
                    <div>
                        <small>Tanggal Pengajuan</small>
                        <strong>{{ $application->submitted_at?->translatedFormat('d F Y H:i') ?? $application->created_at?->translatedFormat('d F Y H:i') ?? '-' }}</strong>
                    </div>
                </div>

                @if($latestNote)
                    <div class="tracking-note">
                        <strong>Catatan terbaru:</strong><br>
                        {{ $latestNote }}
                    </div>
                @endif

                @if($actionRequired)
                    <div class="tracking-note">
                        <strong>Tindakan diperlukan:</strong><br>
                        Terdapat dokumen yang perlu dilengkapi. Silakan login ke akun Anda.
                    </div>
                @endif

                <div class="tracking-actions">
                    <a class="primary-btn" href="{{ route('public.tracking.form') }}">Cek Kode Lain</a>
                    <a class="secondary-btn" href="{{ route('public.home') }}">Beranda</a>
                </div>
            </section>

            <section class="tracking-progress-panel">
                <div class="tracking-show-progress-head">
                    <h3>Tahapan Berkas</h3>
                    <div class="tracking-show-percent">{{ $trackingPercent }}% Selesai <span><i style="width:{{ $trackingPercent }}%"></i></span></div>
                </div>

                <div class="tracking-show-stage-list">
                    @forelse($trackingStages as $stage)
                        <article class="tracking-show-stage {{ $stage['state'] }}">
                            <b>{!! $stage['state'] === 'done' ? '<span></span>' : e($stage['position']) !!}</b>
                            <div>
                                <strong>{{ $stage['position'] }}. {{ $stage['title'] }}</strong>
                                <small>{{ $stage['statusLabel'] }}</small>
                                @if(! empty($stage['note']))
                                    <p style="margin:6px 0 0;color:var(--muted);line-height:1.6">{{ $stage['note'] }}</p>
                                @endif
                            </div>
                            <time>{{ $stage['date'] ?: '-' }}</time>
                        </article>
                    @empty
                        <p class="tracking-empty-progress">Tahapan berkas belum tersedia. Silakan cek kembali secara berkala atau hubungi kantor.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </main>

    <x-public.footer />
    <script src="{{ asset('js/public-home.js') }}?v={{ filemtime(public_path('js/public-home.js')) }}" defer></script>
</body>
</html>
