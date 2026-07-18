<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Perangkat Aktif</title>
    <style>
        body { margin:0; font-family:Arial, sans-serif; color:#10233f; background:#f6f8fb; }
        main { max-width:820px; margin:0 auto; padding:28px 18px; }
        section { background:#fff; border:1px solid #dde6f2; border-radius:10px; padding:18px; margin-bottom:16px; }
        h1 { margin:8px 0; color:#0b2f59; }
        a { color:#0b5bd3; font-weight:700; text-decoration:none; }
        .flash { background:#e9f7ef; border-color:#bbe3c8; }
        .error { background:#fff0f0; border-color:#ffc6c6; color:#b42318; }
        .session { display:grid; grid-template-columns:1fr auto; gap:12px; align-items:center; border-top:1px solid #edf1f7; padding:14px 0; }
        .session:first-child { border-top:0; }
        .session strong, .session span, .session small { display:block; }
        .session span, .session small, p { color:#64748b; line-height:1.5; }
        .badge { display:inline-flex; margin-top:7px; min-height:24px; align-items:center; padding:0 9px; border-radius:999px; background:#e8f8ef; color:#0f7a43; font-size:12px; font-weight:800; }
        button { min-height:36px; padding:0 12px; border:0; border-radius:8px; background:#0b2f59; color:#fff; font-weight:800; cursor:pointer; }
        button.danger { background:#b42318; }
        button:disabled { background:#cbd5e1; cursor:not-allowed; }
        form { margin:0; }
        @media (max-width:640px) { .session { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<main>
    <section>
        <a href="{{ route('profile.show') }}">Kembali ke Profil</a>
        <h1>Perangkat Aktif</h1>
        <p>Daftar ini berasal dari session database Laravel. Session ID, cookie, token, dan IP lengkap tidak ditampilkan.</p>
    </section>

    @if(session('profile_message'))
        <section class="flash">{{ session('profile_message') }}</section>
    @endif

    @if($errors->any())
        <section class="error">{{ $errors->first() }}</section>
    @endif

    <section>
        @forelse($sessions as $session)
            <article class="session">
                <div>
                    <strong>{{ $session->device_name }} - {{ $session->platform }}</strong>
                    <span>IP: {{ $session->masked_ip }}</span>
                    <small>Terakhir aktif: {{ $session->last_seen_at->translatedFormat('d F Y, H:i') }}</small>
                    @if($session->is_current)
                        <span class="badge">Perangkat saat ini</span>
                    @endif
                </div>
                <form method="POST" action="{{ route('profile.sessions.revoke', $session->token) }}">
                    @csrf
                    <button class="danger" type="submit" @disabled($session->is_current)>Cabut</button>
                </form>
            </article>
        @empty
            <p>Tidak ada session aktif lain yang tercatat.</p>
        @endforelse
    </section>

    <section>
        <form method="POST" action="{{ route('profile.sessions.revoke-others') }}">
            @csrf
            <button type="submit">Logout Semua Perangkat Lain</button>
        </form>
    </section>
</main>
</body>
</html>
