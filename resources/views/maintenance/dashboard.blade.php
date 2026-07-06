<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>NOMS System Operations Center</title>
    <style>
        :root{color-scheme:dark;--bg:#07111f;--panel:#0d1a2b;--panel2:#111f33;--line:#26364f;--soft:#172740;--text:#edf4ff;--muted:#9badc7;--gold:#e5ad32;--blue:#3b82f6;--green:#22c55e;--red:#ef4444;--shadow:0 24px 70px rgba(0,0,0,.35)}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(circle at 20% 0,#17365d 0,#07111f 34%,#040912 100%);color:var(--text);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        a{color:inherit;text-decoration:none}button{font:inherit}.soc-shell{display:grid;grid-template-columns:292px 1fr;min-height:100vh}
        .soc-sidebar{position:sticky;top:0;height:100vh;overflow:auto;border-right:1px solid var(--line);background:linear-gradient(180deg,rgba(13,26,43,.98),rgba(7,17,31,.98));box-shadow:var(--shadow)}
        .soc-brand{padding:24px 20px;border-bottom:1px solid var(--line)}.soc-brand small{display:block;color:var(--gold);font-size:11px;letter-spacing:.16em;text-transform:uppercase;font-weight:900}.soc-brand strong{display:block;margin-top:6px;font-size:20px}.soc-brand span{display:block;margin-top:6px;color:var(--muted);font-size:12px;line-height:1.45}
        .soc-nav{display:grid;gap:5px;padding:14px}.soc-nav a{display:grid;grid-template-columns:34px 1fr;gap:10px;align-items:center;padding:11px 12px;border:1px solid transparent;border-radius:16px;color:#d9e6f8}.soc-nav a:hover{background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.08)}.soc-nav a.active{background:linear-gradient(135deg,rgba(229,173,50,.18),rgba(59,130,246,.12));border-color:rgba(229,173,50,.42);box-shadow:inset 3px 0 0 var(--gold)}.soc-nav i{display:grid;place-items:center;width:32px;height:32px;border-radius:12px;background:rgba(255,255,255,.07);font-style:normal;color:var(--gold);font-weight:900}.soc-nav strong{display:block;font-size:13px}.soc-nav small{display:block;margin-top:2px;color:var(--muted);font-size:10px;line-height:1.25}
        .soc-main{min-width:0}.soc-topbar{position:sticky;top:0;z-index:5;display:flex;justify-content:space-between;gap:14px;align-items:center;padding:18px 28px;border-bottom:1px solid var(--line);background:rgba(7,17,31,.78);backdrop-filter:blur(18px)}.soc-topbar p{margin:0;color:var(--gold);font-size:11px;font-weight:900;letter-spacing:.16em;text-transform:uppercase}.soc-topbar h1{margin:3px 0 0;font-size:28px}.soc-topbar span{color:var(--muted);font-size:13px}.soc-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.soc-btn{display:inline-flex;align-items:center;justify-content:center;min-height:42px;border:1px solid var(--line);border-radius:14px;padding:0 15px;background:rgba(255,255,255,.06);color:var(--text);font-weight:900;cursor:pointer}.soc-btn.primary{border-color:rgba(229,173,50,.45);background:linear-gradient(135deg,var(--gold),#c9861c);color:#07111f}.soc-btn.danger{border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.14);color:#fecaca}
        .soc-content{padding:26px 28px 60px}.notice{margin:0 0 18px;padding:14px 16px;border:1px solid rgba(229,173,50,.34);border-radius:18px;background:rgba(229,173,50,.1);color:#ffe9af}.module-hero{display:grid;grid-template-columns:1fr auto;gap:18px;align-items:end;margin-bottom:18px}.module-hero h2{margin:0;font-size:34px}.module-hero p{margin:8px 0 0;color:var(--muted);line-height:1.6}.module-badge{display:grid;place-items:center;width:74px;height:74px;border-radius:24px;background:linear-gradient(135deg,rgba(229,173,50,.25),rgba(59,130,246,.18));border:1px solid rgba(229,173,50,.32);font-size:30px;color:var(--gold);font-weight:900}
        .status-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:18px 0}.soc-card{border:1px solid var(--line);border-radius:22px;background:linear-gradient(180deg,rgba(17,31,51,.96),rgba(13,26,43,.96));box-shadow:0 18px 55px rgba(0,0,0,.22);padding:18px}.soc-card h3{margin:0 0 8px;font-size:18px}.soc-card p{margin:0;color:var(--muted);line-height:1.55}.metric small{display:block;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.08em}.metric strong{display:block;margin-top:8px;font-size:28px}.metric span{display:inline-flex;margin-top:10px;padding:6px 10px;border-radius:999px;background:rgba(34,197,94,.14);color:#86efac;font-size:11px;font-weight:900}.metric span.warn{background:rgba(229,173,50,.14);color:#fde68a}.metric span.bad{background:rgba(239,68,68,.14);color:#fecaca}
        .split{display:grid;grid-template-columns:1.35fr .85fr;gap:16px}.quick-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.quick-grid form{display:block}.quick-action{width:100%;height:100%;text-align:left;border:1px solid var(--line);border-radius:18px;padding:15px;background:rgba(255,255,255,.045);color:var(--text);cursor:pointer}.quick-action strong{display:block}.quick-action small{display:block;margin-top:6px;color:var(--muted);line-height:1.45}
        table{width:100%;border-collapse:collapse;margin-top:10px}th,td{padding:12px 10px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top;font-size:13px}th{color:var(--muted);font-size:10px;letter-spacing:.08em;text-transform:uppercase}.module-body{display:grid;gap:16px}.module-list{display:grid;gap:10px}.module-list article{display:flex;justify-content:space-between;gap:14px;align-items:center;padding:14px;border:1px solid var(--line);border-radius:18px;background:rgba(255,255,255,.04)}.module-list b{display:block}.module-list small{display:block;margin-top:3px;color:var(--muted)}.pill{display:inline-flex;align-items:center;border-radius:999px;padding:7px 10px;background:rgba(59,130,246,.16);color:#bfdbfe;font-size:11px;font-weight:900}.pill.ok{background:rgba(34,197,94,.14);color:#bbf7d0}.pill.warn{background:rgba(229,173,50,.14);color:#fde68a}.pill.bad{background:rgba(239,68,68,.14);color:#fecaca}
        .soc-pagination{margin-top:12px}.soc-pagination nav{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}.soc-pagination p{margin:0;color:var(--muted);font-size:11px}.soc-pagination span,.soc-pagination a{font-size:11px!important;line-height:1!important}.soc-pagination a,.soc-pagination span[aria-current] span,.soc-pagination span[aria-disabled] span{display:inline-flex!important;align-items:center!important;justify-content:center!important;min-width:30px!important;height:30px!important;padding:0 9px!important;border-radius:10px!important;border:1px solid var(--line)!important;background:rgba(255,255,255,.045)!important;color:var(--text)!important;box-shadow:none!important}.soc-pagination span[aria-current] span{background:linear-gradient(135deg,var(--gold),#c9861c)!important;color:#07111f!important;border-color:rgba(229,173,50,.55)!important;font-weight:900!important}.soc-pagination span[aria-disabled] span{opacity:.45!important}.soc-pagination svg{width:13px!important;height:13px!important}
        .confirm-row{display:flex;gap:8px;align-items:center;margin-top:12px;color:var(--muted);font-size:12px}.confirm-row input{accent-color:var(--gold)}.empty{padding:22px;border:1px dashed var(--line);border-radius:18px;color:var(--muted)}
        .soc-modal{position:fixed;inset:0;z-index:50;display:none;place-items:center;padding:20px;background:rgba(3,7,18,.72);backdrop-filter:blur(14px)}.soc-modal.active{display:grid}.soc-modal-card{width:min(460px,100%);border:1px solid rgba(229,173,50,.35);border-radius:24px;background:linear-gradient(180deg,#111f33,#07111f);box-shadow:var(--shadow);padding:22px}.soc-modal-card h3{margin:0 0 8px}.soc-modal-card p{margin:0;color:var(--muted);line-height:1.55}.soc-modal-actions{display:flex;gap:10px;justify-content:flex-end;margin-top:18px;flex-wrap:wrap}
        @media(max-width:1100px){.soc-shell{grid-template-columns:1fr}.soc-sidebar{position:relative;height:auto}.soc-nav{grid-template-columns:repeat(2,minmax(0,1fr))}.split,.status-grid{grid-template-columns:1fr}.module-hero{grid-template-columns:1fr}.quick-grid{grid-template-columns:1fr}}@media(max-width:620px){.soc-content,.soc-topbar{padding-left:16px;padding-right:16px}.soc-nav{grid-template-columns:1fr}.soc-topbar{align-items:flex-start;flex-direction:column}.module-hero h2{font-size:27px}}
    </style>
</head>
<body>
@php
    $databaseOk = data_get($health, 'database.status') === 'ok';
    $debugSafe = $health['app_debug'] === 'false';
    $storageOk = (bool) data_get($health, 'storage_private.exists');
@endphp
<div class="soc-shell">
    <aside class="soc-sidebar">
        <div class="soc-brand">
            <small>NOMS Enterprise</small>
            <strong>System Operations Center</strong>
            <span>Pusat kendali teknis untuk keamanan, monitoring, recovery, dan maintenance sistem.</span>
        </div>
        <nav class="soc-nav" aria-label="SOC Modules">
            @foreach ($modules as $key => $module)
                <a class="{{ $activeModule === $key ? 'active' : '' }}" href="{{ $key === 'overview' ? route('maintenance.dashboard') : route('maintenance.module', $key) }}">
                    <i>{{ $module['icon'] }}</i>
                    <span><strong>{{ $module['label'] }}</strong><small>{{ $module['desc'] }}</small></span>
                </a>
            @endforeach
        </nav>
    </aside>

    <section class="soc-main">
        <header class="soc-topbar">
            <div>
                <p>Secure Operations Console</p>
                <h1>{{ $title }}</h1>
                <span>Re-authenticated session · Role: {{ auth()->user()?->role }} · Audit enabled</span>
            </div>
            <div class="soc-actions">
                <a class="soc-btn" href="{{ route('notaris.dashboard') }}">Dashboard Notaris</a>
                <a class="soc-btn" href="{{ url('/') }}">Public</a>
                <form method="POST" action="{{ route('maintenance.lock') }}" data-confirm-action="Kunci akses SOC sekarang?">@csrf<button class="soc-btn danger" type="submit">Kunci SOC</button></form>
            </div>
        </header>

        <main class="soc-content">
            @if (session('soc_notice'))
                <p class="notice">{{ session('soc_notice') }}</p>
            @endif

            <section class="module-hero">
                <div>
                    <h2>{{ $activeModuleMeta['label'] }}</h2>
                    <p>{{ $activeModuleMeta['desc'] }}</p>
                </div>
                <div class="module-badge">{{ $activeModuleMeta['icon'] }}</div>
            </section>

            <section class="status-grid">
                <article class="soc-card metric"><small>Database</small><strong>{{ $databaseOk ? 'Online' : 'Error' }}</strong><span class="{{ $databaseOk ? '' : 'bad' }}">{{ data_get($health, 'database.connection') }}</span></article>
                <article class="soc-card metric"><small>Storage</small><strong>{{ $storageOk ? 'Ready' : 'Check' }}</strong><span class="{{ $storageOk ? '' : 'warn' }}">{{ data_get($health, 'storage_private.free_space') }}</span></article>
                <article class="soc-card metric"><small>Runtime</small><strong>Laravel {{ $health['laravel_version'] }}</strong><span>PHP {{ $health['php_version'] }}</span></article>
                <article class="soc-card metric"><small>Debug Mode</small><strong>{{ strtoupper($health['app_debug']) }}</strong><span class="{{ $debugSafe ? '' : 'bad' }}">{{ $debugSafe ? 'Production safe' : 'Local/dev mode' }}</span></article>
            </section>

            @if ($activeModule === 'overview')
                <section class="split">
                    <article class="soc-card">
                        <h3>Quick Actions</h3>
                        <p>Aksi cepat di bawah ini belum mengeksekusi perubahan destruktif; semua request dicatat ke audit trail terlebih dahulu.</p>
                        <div class="quick-grid" style="margin-top:14px">
                            @foreach ($quickActions as $action)
                                <form method="POST" action="{{ route('maintenance.action', $action['module']) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="{{ $action['action'] }}">
                                    <label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Konfirmasi request audit</label>
                                    <button class="quick-action" type="submit"><strong>{{ $action['label'] }}</strong><small>{{ $action['desc'] }}</small></button>
                                </form>
                            @endforeach
                        </div>
                    </article>
                    <article class="soc-card">
                        <h3>Operational Posture</h3>
                        <div class="module-list">
                            <article><div><b>Re-authentication</b><small>Session SOC dibatasi timeout.</small></div><span class="pill ok">Active</span></article>
                            <article><div><b>Policy Gate</b><small>Hanya role notary yang boleh masuk.</small></div><span class="pill ok">Enforced</span></article>
                            <article><div><b>Sensitive Executor</b><small>Aksi nyata backup/restore belum diaktifkan.</small></div><span class="pill warn">Safe Mode</span></article>
                            <article><div><b>Audit Trail</b><small>Aktivitas SOC dicatat.</small></div><span class="pill ok">Enabled</span></article>
                        </div>
                    </article>
                </section>
            @elseif ($activeModule === 'audit-trail')
                <article class="soc-card">
                    <h3>Audit Trail</h3>
                    <p>Catatan aktivitas sensitif SOC dan akses maintenance.</p>
                    @include('maintenance.partials.audit-table')
                </article>
            @elseif ($activeModule === 'backup-manager')
                <section class="split">
                    <article class="soc-card">
                        <h3>Backup Manager</h3>
                        <p>Backend saat ini membuat manifest backup aman terlebih dahulu. Arsip/dump nyata akan diaktifkan setelah strategi enkripsi dan retensi final.</p>
                        <div class="quick-grid" style="margin-top:14px">
                            @foreach ([['database','Database'], ['uploads','Uploads'], ['full','Full System']] as [$type, $label])
                                <form method="POST" action="{{ route('maintenance.backup.'.$type) }}" data-confirm-action="Buat backup {{ $label }} sekarang?">
                                    @csrf
                                    <input type="hidden" name="type" value="{{ $type }}">
                                    <input type="hidden" name="label" value="{{ $label }}">
                                    <label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Konfirmasi backup {{ $label }}</label>
                                    <button class="quick-action" type="submit"><strong>{{ $label }} Backup</strong><small>Buat manifest dan catat audit trail.</small></button>
                                </form>
                            @endforeach
                        </div>
                    </article>
                    <article class="soc-card">
                        <h3>Backup Records</h3>
                        <div class="module-list">
                            @forelse ($backups as $backup)
                                <article>
                                    <div><b>{{ $backup->file_name }}</b><small>{{ $backup->type }} · {{ number_format($backup->size / 1024, 2) }} KB · {{ $backup->status }} · {{ $backup->encrypted ? 'Encrypted' : 'Private + SHA256' }}</small></div>
                                    <div class="soc-actions">
                                        <form method="POST" action="{{ route('maintenance.backup.verify', $backup) }}" data-confirm-action="Verifikasi hash backup ini?">
                                            @csrf
                                            <input type="hidden" name="confirmation" value="1">
                                            <button class="soc-btn" type="submit">Verifikasi</button>
                                        </form>
                                        <form method="POST" action="{{ route('maintenance.backup.delete', $backup) }}" data-confirm-action="Hapus backup ini permanen?">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="confirmation" value="1">
                                            <button class="soc-btn danger" type="submit">Hapus</button>
                                        </form>
                                        <span class="pill {{ $backup->status === 'success' ? 'ok' : ($backup->status === 'failed' ? 'bad' : 'warn') }}">{{ $backup->created_at->format('d M H:i') }}</span>
                                    </div>
                                </article>
                            @empty
                                <div class="empty">Belum ada backup record.</div>
                            @endforelse
                        </div>
                    </article>
                </section>
            @elseif ($activeModule === 'storage-manager')
                <section class="split">
                    <article class="soc-card">
                        <h3>Storage Manager</h3>
                        <p>Scan storage menghitung file, ukuran, dan ekstensi berisiko tanpa menghapus file.</p>
                        <form method="POST" action="{{ route('maintenance.storage.scan') }}" style="margin-top:14px" data-confirm-action="Scan storage private sekarang?">
                            @csrf
                            <label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Konfirmasi scan storage</label>
                            <button class="soc-btn primary" type="submit" style="margin-top:12px">Scan Storage</button>
                        </form>
                        <form method="POST" action="{{ route('maintenance.storage.clean-preview') }}" style="margin-top:10px" data-confirm-action="Buat preview pembersihan storage?">
                            @csrf
                            <label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Konfirmasi preview pembersihan</label>
                            <button class="soc-btn" type="submit" style="margin-top:12px">Clean Preview</button>
                        </form>
                    </article>
                    <article class="soc-card">
                        <h3>Latest Scan</h3>
                        @if ($latestStorageScan)
                            <div class="module-list">
                                <article><div><b>{{ $latestStorageScan->files_count }} file</b><small>Total {{ number_format($latestStorageScan->total_size / 1024 / 1024, 2) }} MB</small></div><span class="pill ok">Scanned</span></article>
                                <article><div><b>{{ $latestStorageScan->suspicious_count }} suspicious</b><small>Ekstensi executable di storage.</small></div><span class="pill {{ $latestStorageScan->suspicious_count ? 'bad' : 'ok' }}">{{ $latestStorageScan->suspicious_count ? 'Review' : 'Clean' }}</span></article>
                            </div>
                        @else
                            <div class="empty">Belum ada scan storage.</div>
                        @endif
                    </article>
                </section>
            @elseif ($activeModule === 'cache-manager')
                <section class="split">
                    <article class="soc-card">
                        <h3>Cache Manager</h3>
                        <p>Aksi cache menjalankan Artisan resmi Laravel dan selalu masuk audit trail.</p>
                        <form method="POST" action="{{ route('maintenance.cache.clear') }}" style="margin-top:14px" data-confirm-action="Clear application cache sekarang?">@csrf<label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Konfirmasi clear cache</label><button class="soc-btn primary" type="submit" style="margin-top:12px">Clear Cache</button></form>
                        <form method="POST" action="{{ route('maintenance.cache.optimize') }}" style="margin-top:10px" data-confirm-action="Optimize cache Laravel sekarang?">@csrf<label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Konfirmasi optimize cache</label><button class="soc-btn" type="submit" style="margin-top:12px">Optimize Cache</button></form>
                    </article>
                    <article class="soc-card"><h3>Cache Drivers</h3><div class="module-list"><article><div><b>{{ $health['cache_driver'] }}</b><small>Application cache</small></div><span class="pill">Cache</span></article><article><div><b>{{ $health['session_driver'] }}</b><small>Session storage</small></div><span class="pill">Session</span></article></div></article>
                </section>
            @elseif ($activeModule === 'queue-monitor')
                <section class="split">
                    <article class="soc-card">
                        <h3>Queue Monitor</h3>
                        <p>Restart queue mengirim sinyal aman `queue:restart` untuk worker aktif.</p>
                        <form method="POST" action="{{ route('maintenance.queue.restart') }}" style="margin-top:14px" data-confirm-action="Restart queue worker sekarang?">@csrf<label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Konfirmasi restart queue</label><button class="soc-btn primary" type="submit" style="margin-top:12px">Restart Queue</button></form>
                    </article>
                    <article class="soc-card"><h3>Queue Status</h3><div class="module-list"><article><div><b>{{ $health['queue_connection'] }}</b><small>Koneksi queue Laravel.</small></div><span class="pill ok">Configured</span></article></div></article>
                </section>
            @elseif ($activeModule === 'scheduler')
                <section class="split">
                    <article class="soc-card">
                        <h3>Scheduler Status</h3>
                        <p>Jalankan scheduler Laravel hanya dari command whitelist dan catat hasilnya ke audit trail.</p>
                        <form method="POST" action="{{ route('maintenance.scheduler.run') }}" style="margin-top:14px" data-confirm-action="Jalankan scheduler Laravel sekarang?">
                            @csrf
                            <label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Konfirmasi jalankan scheduler</label>
                            <button class="soc-btn primary" type="submit" style="margin-top:12px">Jalankan Scheduler</button>
                        </form>
                    </article>
                    <article class="soc-card">
                        <h3>Schedule Health</h3>
                        <div class="module-list">
                            <article><div><b>{{ data_get($system_health, 'scheduler_status.status', 'configured') }}</b><small>Scheduler command memakai whitelist.</small></div><span class="pill ok">Safe</span></article>
                        </div>
                    </article>
                </section>
            @elseif ($activeModule === 'emergency-mode')
                <section class="split">
                    <article class="soc-card">
                        <h3>Emergency Mode</h3>
                        <p>Mode darurat membuat flag internal dan audit record. Ini belum mematikan public app sampai rule bisnis final disetujui.</p>
                        <form method="POST" action="{{ route('maintenance.emergency.enable') }}" style="margin-top:14px" data-confirm-action="Aktifkan Emergency Mode? User biasa akan dibatasi.">@csrf<input type="hidden" name="reason" value="Diaktifkan dari SOC"><label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Konfirmasi aktifkan Emergency Mode</label><button class="soc-btn danger" type="submit" style="margin-top:12px">Enable Emergency</button></form>
                        <form method="POST" action="{{ route('maintenance.emergency.disable') }}" style="margin-top:10px" data-confirm-action="Nonaktifkan Emergency Mode?">@csrf<input type="hidden" name="reason" value="Dinonaktifkan dari SOC"><label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Konfirmasi nonaktifkan Emergency Mode</label><button class="soc-btn" type="submit" style="margin-top:12px">Disable Emergency</button></form>
                    </article>
                    <article class="soc-card"><h3>Current State</h3><div class="module-list"><article><div><b>{{ $emergencyEnabled ? 'Enabled' : 'Disabled' }}</b><small>{{ $emergencyState?->reason ?: 'Tidak ada catatan darurat aktif.' }}</small></div><span class="pill {{ $emergencyEnabled ? 'bad' : 'ok' }}">{{ $emergencyEnabled ? 'Emergency' : 'Normal' }}</span></article></div></article>
                </section>
            @elseif ($activeModule === 'about-server')
                <article class="soc-card">
                    <h3>About Server</h3>
                    <div class="module-list">
                        <article><div><b>Environment</b><small>{{ $health['app_env'] }}</small></div><span class="pill">{{ config('app.url') }}</span></article>
                        <article><div><b>Laravel</b><small>{{ $health['laravel_version'] }}</small></div><span class="pill ok">Framework</span></article>
                        <article><div><b>PHP</b><small>{{ $health['php_version'] }}</small></div><span class="pill ok">Runtime</span></article>
                        <article><div><b>Cache / Queue / Session</b><small>{{ $health['cache_driver'] }} · {{ $health['queue_connection'] }} · {{ $health['session_driver'] }}</small></div><span class="pill">Config</span></article>
                    </div>
                </article>
            @else
                <section class="split">
                    <article class="soc-card">
                        <h3>{{ $activeModuleMeta['label'] }} Control Plane</h3>
                        <p>Modul ini sudah ditempatkan di SOC dan diamankan oleh auth, policy, middleware re-authentication, throttle, serta audit trail.</p>
                        <div class="module-list" style="margin-top:14px">
                            <article><div><b>Access Guard</b><small>Auth + role notary + maintenance verified.</small></div><span class="pill ok">Protected</span></article>
                            <article><div><b>Audit Trail</b><small>View dan request aksi dicatat.</small></div><span class="pill ok">Enabled</span></article>
                            <article><div><b>Execution Mode</b><small>Aksi nyata dibuat bertahap agar tidak merusak data.</small></div><span class="pill warn">Manual approval</span></article>
                        </div>
                    </article>
                    <article class="soc-card">
                        <h3>Request Sensitive Action</h3>
                        <p>Gunakan form ini untuk mencatat permintaan aksi. Executor nyata akan kita aktifkan per modul setelah desain backup/restore aman.</p>
                        <form method="POST" action="{{ route('maintenance.action', $activeModule) }}" style="margin-top:14px">
                            @csrf
                            <input type="hidden" name="action" value="module_action_request">
                            <label class="confirm-row"><input type="checkbox" name="confirmation" value="1" required> Saya paham aksi sensitif harus diaudit dan dikonfirmasi ulang.</label>
                            <button class="soc-btn primary" type="submit" style="margin-top:12px;width:100%">Catat Request Modul</button>
                        </form>
                    </article>
                </section>
            @endif

            @if ($activeModule !== 'audit-trail')
                <article class="soc-card" style="margin-top:16px">
                    <h3>Recent Audit</h3>
                    @include('maintenance.partials.audit-table')
                </article>
            @endif
        </main>
    </section>
</div>
<div class="soc-modal" id="socConfirmModal" aria-hidden="true">
    <div class="soc-modal-card" role="dialog" aria-modal="true" aria-labelledby="socConfirmTitle">
        <h3 id="socConfirmTitle">Konfirmasi Aksi Sensitif</h3>
        <p id="socConfirmText">Aksi ini akan dicatat ke audit trail dan hanya boleh dijalankan oleh akun berwenang.</p>
        <div class="soc-modal-actions">
            <button class="soc-btn" type="button" id="socConfirmCancel">Batal</button>
            <button class="soc-btn danger" type="button" id="socConfirmSubmit">Lanjutkan</button>
        </div>
    </div>
</div>
<script>
    (() => {
        const modal = document.getElementById('socConfirmModal');
        const text = document.getElementById('socConfirmText');
        const cancel = document.getElementById('socConfirmCancel');
        const submit = document.getElementById('socConfirmSubmit');
        let pendingForm = null;

        document.querySelectorAll('form[data-confirm-action]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.confirmed === '1') {
                    return;
                }

                event.preventDefault();
                pendingForm = form;
                text.textContent = form.dataset.confirmAction || 'Konfirmasi aksi sensitif ini?';
                modal.classList.add('active');
                modal.setAttribute('aria-hidden', 'false');
            });
        });

        cancel.addEventListener('click', () => {
            pendingForm = null;
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
        });

        submit.addEventListener('click', () => {
            if (! pendingForm) {
                return;
            }

            pendingForm.dataset.confirmed = '1';
            pendingForm.submit();
        });
    })();
</script>
</body>
</html>
