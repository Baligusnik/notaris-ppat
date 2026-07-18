@php
    $formatDateTime = fn ($date) => $date ? \Carbon\Carbon::parse($date)->translatedFormat('d F Y, H:i') : '-';
    $metadataPreview = function ($metadata) {
        $safe = collect((array) $metadata)
            ->reject(fn ($value, $key) => in_array($key, ['password', 'token', 'otp', 'file', 'attachment', 'internal_note'], true))
            ->take(8)
            ->map(fn ($value, $key) => $key . ': ' . (is_scalar($value) || $value === null ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE)))
            ->implode("\n");

        return $safe ?: '-';
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Audit Trail - Dashboard Notaris</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v={{ filemtime(public_path('css/admin-dashboard.css')) }}">
    <style>
        body{background:#f5f7fb;color:#102345;font-family:"Plus Jakarta Sans",sans-serif}
        .audit-shell{max-width:1180px;margin:0 auto;padding:28px 18px 46px}
        .audit-top{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin-bottom:18px}
        .audit-top p{margin:0 0 6px;color:#b98516;font-size:12px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
        .audit-top h1{margin:0;font-size:28px}
        .back-link{display:inline-flex;align-items:center;min-height:38px;padding:0 14px;border:1px solid #d9e1ee;border-radius:8px;background:#fff;color:#102345;text-decoration:none;font-weight:700}
        .audit-card{background:#fff;border:1px solid #dce4ef;border-radius:12px;box-shadow:0 16px 36px rgba(15,35,69,.07);padding:18px;margin-bottom:16px}
        .audit-filter{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
        .audit-filter label{display:grid;gap:5px;font-size:12px;font-weight:800;color:#64748b}
        .audit-filter input{border:1px solid #d9e1ee;border-radius:8px;padding:10px;color:#102345;font:inherit}
        .audit-filter button{align-self:end;border:0;border-radius:8px;min-height:41px;background:#0a376c;color:#fff;font-weight:800}
        .audit-table{width:100%;border-collapse:collapse;font-size:13px}
        .audit-table th,.audit-table td{border-bottom:1px solid #edf1f7;padding:11px 9px;text-align:left;vertical-align:top}
        .audit-table th{color:#64748b;font-size:11px;text-transform:uppercase;letter-spacing:.08em}
        .audit-table strong{display:block;color:#102345}
        .audit-table small{display:block;color:#64748b;margin-top:3px}
        .metadata-box{white-space:pre-wrap;max-width:320px;color:#475569}
        .pagination-wrap{margin-top:12px}
        @media(max-width:900px){.audit-filter{grid-template-columns:1fr}.audit-table{display:block;overflow-x:auto}.audit-top{flex-direction:column}}
    </style>
</head>
<body>
<main class="audit-shell">
    <div class="audit-top">
        <div>
            <p>Audit Trail</p>
            <h1>Aktivitas Sistem</h1>
            <small>Riwayat aktivitas penting NOMS yang sudah disanitasi.</small>
        </div>
        <a class="back-link" href="{{ route('notaris.dashboard') }}">Kembali</a>
    </div>

    <section class="audit-card">
        <form class="audit-filter" method="GET" action="{{ route('notaris.audit-trails.index') }}">
            <label>Dari Tanggal<input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
            <label>Sampai Tanggal<input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
            <label>User ID<input name="user_id" value="{{ $filters['user_id'] ?? '' }}" inputmode="numeric"></label>
            <label>Role<input name="role" value="{{ $filters['role'] ?? '' }}" placeholder="notary/admin/staff/user"></label>
            <label>Action<input name="action" value="{{ $filters['action'] ?? '' }}" placeholder="appointment.approved"></label>
            <label>Modul<input name="category" value="{{ $filters['category'] ?? '' }}" placeholder="appointment"></label>
            <label>Application ID<input name="application_id" value="{{ $filters['application_id'] ?? '' }}" inputmode="numeric"></label>
            <label>Kata Kunci<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="target/action"></label>
            <button type="submit">Filter</button>
        </form>
    </section>

    <section class="audit-card">
        <table class="audit-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Actor</th>
                    <th>Action</th>
                    <th>Target</th>
                    <th>Status</th>
                    <th>Metadata Aman</th>
                </tr>
            </thead>
            <tbody>
                @forelse($auditEvents as $event)
                    <tr>
                        <td>{{ $formatDateTime($event->created_at) }}</td>
                        <td>
                            <strong>{{ $event->user?->name ?? 'System/Guest' }}</strong>
                            <small>{{ $event->actor_role ?? $event->role ?? '-' }} · ID {{ $event->user_id ?? '-' }}</small>
                        </td>
                        <td>
                            <strong>{{ $event->action }}</strong>
                            <small>{{ $event->category ?? '-' }}</small>
                        </td>
                        <td>
                            <strong>{{ $event->target_type ?? $event->object_type ?? '-' }}</strong>
                            <small>{{ $event->target_id ?? $event->object_id ?? '-' }} · App {{ $event->application_id ?? '-' }}</small>
                        </td>
                        <td>{{ $event->status }}</td>
                        <td><div class="metadata-box">{{ $metadataPreview($event->metadata) }}</div></td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada data audit sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="pagination-wrap">{{ $auditEvents->links() }}</div>
    </section>
</main>
</body>
</html>
