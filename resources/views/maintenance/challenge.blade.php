<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Maintenance Center</title>
    <style>
        :root { color-scheme: dark; --bg:#061425; --card:#101f33; --line:#263a56; --gold:#f6c453; --text:#f8fafc; --muted:#b8c4d6; --danger:#ff6b6b; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: radial-gradient(circle at top, #16365d 0, var(--bg) 45%, #040b14 100%); color: var(--text); font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        main { width: min(100%, 520px); border: 1px solid var(--line); border-radius: 28px; padding: 30px; background: rgba(16,31,51,.9); box-shadow: 0 28px 80px rgba(0,0,0,.42); }
        .eyebrow { margin: 0 0 8px; color: var(--gold); font-size: 12px; letter-spacing: .16em; text-transform: uppercase; font-weight: 800; }
        h1 { margin: 0 0 10px; font-size: clamp(30px, 6vw, 44px); line-height: 1; }
        p { color: var(--muted); line-height: 1.65; }
        label { display: block; margin: 20px 0 8px; font-weight: 800; }
        input { width: 100%; border: 1px solid var(--line); border-radius: 16px; padding: 15px 16px; background: #071326; color: var(--text); font: inherit; }
        .password-wrap { position: relative; }
        .password-wrap input { padding-right: 58px; }
        .password-toggle { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); width: 42px; height: 42px; min-height: 42px; border: 1px solid var(--line); border-radius: 14px; padding: 0; background: rgba(255,255,255,.06); color: var(--gold); box-shadow: none; }
        .password-toggle svg { width: 21px; height: 21px; display: block; }
        .password-toggle .eye-off { display: none; }
        .password-toggle.is-visible .eye { display: none; }
        .password-toggle.is-visible .eye-off { display: block; }
        button, a.button { display: inline-flex; justify-content: center; align-items: center; min-height: 48px; border: 0; border-radius: 16px; padding: 0 18px; background: linear-gradient(135deg, var(--gold), #d99a20); color: #071326; font-weight: 900; text-decoration: none; cursor: pointer; }
        .actions { display: flex; gap: 10px; align-items: center; margin-top: 18px; flex-wrap: wrap; }
        .alert { border: 1px solid rgba(255,107,107,.35); background: rgba(255,107,107,.12); color: #ffd8d8; padding: 14px 16px; border-radius: 16px; margin: 16px 0; }
        code { display: block; white-space: normal; margin-top: 8px; padding: 12px; border-radius: 12px; color: #fff2bf; background: rgba(246,196,83,.11); }
    </style>
</head>
<body>
    <main>
        <p class="eyebrow">Security Re-Authentication</p>
        <h1>Maintenance Center</h1>
        <p>Masukkan password maintenance khusus untuk membuka fitur audit, health check, backup, restore, dan tools teknis sistem.</p>

        @if (! $isConfigured)
            <div class="alert">
                <strong>Belum dikonfigurasi.</strong>
                Set `MAINTENANCE_PASSWORD_HASH` di `.env` sebelum fitur maintenance bisa digunakan.
                <code>php artisan tinker<br>Hash::make('password-kuat-anda')</code>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('maintenance.verify') }}">
            @csrf
            <label for="maintenance_password">Password Maintenance</label>
            <div class="password-wrap">
                <input id="maintenance_password" name="maintenance_password" type="password" autocomplete="current-password" required autofocus>
                <button class="password-toggle" type="button" data-toggle-password="maintenance_password" aria-label="Lihat password" aria-pressed="false">
                    <svg class="eye" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                        <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
                    </svg>
                    <svg class="eye-off" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3 3l18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <path d="M10.7 5.2A10.7 10.7 0 0 1 12 5c6 0 9.5 7 9.5 7a18 18 0 0 1-3 3.8M6.4 6.8C3.8 8.6 2.5 12 2.5 12s3.5 7 9.5 7c1.7 0 3.1-.4 4.4-1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M9.9 9.9A3 3 0 0 0 14.1 14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </button>
            </div>
            <div class="actions">
                <button type="submit">Buka Maintenance</button>
                <a class="button" href="{{ url('/') }}">Kembali</a>
            </div>
        </form>
    </main>
    <script>
        document.addEventListener('click', (event) => {
            const toggle = event.target.closest('[data-toggle-password]');

            if (! toggle) {
                return;
            }

            const input = document.getElementById(toggle.dataset.togglePassword);

            if (! input) {
                return;
            }

            const isVisible = input.type === 'text';
            input.type = isVisible ? 'password' : 'text';
            toggle.classList.toggle('is-visible', ! isVisible);
            toggle.setAttribute('aria-pressed', String(! isVisible));
            toggle.setAttribute('aria-label', isVisible ? 'Lihat password' : 'Sembunyikan password');
        });
    </script>
</body>
</html>
