<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'NOMS Auth' }}</title>
    <script>
        (() => {
            const theme = localStorage.getItem('publicTheme')
                || localStorage.getItem('userDashboardTheme')
                || localStorage.getItem('adminDashboardTheme')
                || 'light';

            document.documentElement.dataset.theme = theme === 'dark' ? 'dark' : 'light';
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        :root{--navy:#07172d;--navy2:#0d2848;--gold:#e9b949;--gold2:#c98a24;--text:#eef5ff;--muted:#b8c6dc;--line:rgba(231,190,100,.26);--white:#fff;--auth-bg:radial-gradient(circle at 18% 18%,rgba(233,185,73,.2),transparent 26%),linear-gradient(135deg,#030812,#07172d 46%,#102d50);--hero-glow:radial-gradient(circle,rgba(233,185,73,.18),rgba(59,130,246,.09) 44%,transparent 72%);--card-bg:linear-gradient(180deg,rgba(13,40,72,.94),rgba(7,23,45,.98));--field-bg:rgba(255,255,255,.08);--field-text:#fff;--captcha-bg:rgba(233,185,73,.08);--tagline-bg:rgba(255,255,255,.06);--shadow:0 34px 90px rgba(0,0,0,.38),inset 0 1px 0 rgba(255,255,255,.06)}
        :root[data-theme="light"]{--navy:#17365d;--navy2:#f8fbff;--text:#0a1f3b;--muted:#60708a;--line:rgba(203,155,48,.32);--auth-bg:radial-gradient(circle at 18% 18%,rgba(233,185,73,.2),transparent 26%),linear-gradient(135deg,#ffffff,#eef5ff 48%,#f8fbff);--hero-glow:radial-gradient(circle,rgba(233,185,73,.2),rgba(23,54,93,.08) 44%,transparent 72%);--card-bg:linear-gradient(180deg,rgba(255,255,255,.96),rgba(245,249,255,.98));--field-bg:#fff;--field-text:#0a1f3b;--captcha-bg:rgba(233,185,73,.12);--tagline-bg:rgba(255,255,255,.72);--shadow:0 34px 90px rgba(23,54,93,.15),inset 0 1px 0 rgba(255,255,255,.9)}
        *{box-sizing:border-box}[hidden]{display:none!important}body{margin:0;min-height:100vh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--text);background:var(--auth-bg)}
        a{color:var(--gold);font-weight:900;text-decoration:none}button,input{font:inherit}.auth-shell{min-height:100vh;display:grid;grid-template-columns:minmax(320px,.9fr) minmax(360px,1fr)}
        .auth-hero{position:relative;display:flex;align-items:center;padding:54px clamp(24px,5vw,72px);overflow:hidden}.auth-hero:before{content:"";position:absolute;width:620px;height:620px;border-radius:999px;background:var(--hero-glow);left:-180px;bottom:-190px;animation:floatGlow 7s ease-in-out infinite alternate}.auth-hero-inner{position:relative;z-index:1;max-width:620px}.auth-logos{display:flex;gap:12px;margin-bottom:30px}.auth-logos img{width:58px;height:58px;object-fit:contain;background:#fff;border:1px solid rgba(233,185,73,.45);border-radius:18px;padding:5px;box-shadow:0 16px 36px rgba(0,0,0,.28)}
        .auth-kicker{color:var(--gold);font-size:12px;letter-spacing:.18em;text-transform:uppercase;font-weight:900}.auth-hero h1{margin:10px 0 14px;font-family:"Playfair Display",serif;font-size:clamp(34px,5vw,62px);line-height:1.02}.auth-hero p{margin:0;color:var(--muted);font-size:17px;line-height:1.75}.auth-tagline{margin-top:26px;padding:16px 18px;border:1px solid var(--line);border-radius:22px;background:var(--tagline-bg);backdrop-filter:blur(10px)}
        .auth-main{display:grid;place-items:center;padding:34px 20px}.auth-card{width:min(460px,100%);border:1px solid var(--line);border-radius:30px;padding:30px;background:var(--card-bg);box-shadow:var(--shadow);animation:cardIn .45s ease both}.auth-card h2{margin:0 0 8px;font-family:"Playfair Display",serif;font-size:34px}.auth-card>p{margin:0 0 22px;color:var(--muted);line-height:1.55}.auth-alert{margin:0 0 16px;padding:12px 14px;border-radius:16px;background:#fef3f2;color:#b42318;font-weight:900;line-height:1.45}.auth-alert.ok{background:#ecfdf3;color:#047857}.auth-alert.warn{background:#fffaeb;color:#b54708}
        .auth-field{display:grid;gap:8px;margin-top:14px}.auth-field span{color:var(--gold);font-weight:900;font-size:12px;letter-spacing:.09em;text-transform:uppercase}.auth-field input{width:100%;border:1px solid rgba(120,138,166,.32);border-radius:16px;background:var(--field-bg);color:var(--field-text);padding:14px 15px;outline:none}.auth-field input:focus{border-color:var(--gold);box-shadow:0 0 0 4px rgba(233,185,73,.13)}.auth-error{margin:7px 0 0;color:#ef4444;font-size:13px;font-weight:800}
        .auth-password-wrap{position:relative}.auth-password-wrap input{padding-right:58px}.auth-password-toggle{position:absolute;right:8px;top:50%;transform:translateY(-50%);width:42px;height:42px;border:1px solid rgba(120,138,166,.32);border-radius:14px;background:rgba(255,255,255,.08);color:var(--gold);display:grid;place-items:center;cursor:pointer}.auth-password-toggle svg{width:21px;height:21px}.auth-password-toggle .eye-off{display:none}.auth-password-toggle.is-visible .eye{display:none}.auth-password-toggle.is-visible .eye-off{display:block}
        .auth-captcha{display:grid;grid-template-columns:1fr 132px;gap:10px;align-items:center;margin-top:16px;padding:13px;border:1px solid rgba(233,185,73,.28);border-radius:18px;background:var(--captcha-bg)}.auth-captcha strong{display:block;color:var(--text);font-size:20px}.auth-captcha small{display:block;color:var(--gold);font-weight:900;text-transform:uppercase;letter-spacing:.09em}.auth-captcha input{border:1px solid rgba(120,138,166,.32);border-radius:14px;background:var(--field-bg);color:var(--field-text);padding:12px;text-align:center}
        .auth-role-picker{display:grid;gap:10px;margin:16px 0;padding:12px;border:1px solid var(--line);border-radius:20px;background:var(--captcha-bg)}.auth-role-picker>span{color:var(--gold);font-weight:900;font-size:12px;letter-spacing:.09em;text-transform:uppercase}.auth-role-picker label,.auth-role-picker button{display:grid;grid-template-columns:auto 1fr;gap:2px 10px;align-items:center;text-align:left;padding:12px;border:1px solid rgba(120,138,166,.26);border-radius:16px;background:rgba(255,255,255,.05);cursor:pointer;color:inherit}.auth-role-picker button:before{content:"";grid-row:1/3;width:13px;height:13px;border:2px solid var(--muted);border-radius:999px}.auth-role-picker button:hover{border-color:var(--gold);transform:translateY(-1px)}.auth-role-picker input{grid-row:1/3;accent-color:var(--gold)}.auth-role-picker b{color:var(--text);font-size:14px}.auth-role-picker small{color:var(--muted);line-height:1.4}.auth-role-picker label.disabled{opacity:.55;cursor:not-allowed}.auth-role-note{padding:10px 12px;border:1px dashed var(--line);border-radius:16px;color:var(--muted);font-size:13px;font-weight:800}.auth-register-choice{animation:cardIn .35s ease both}.auth-role-back{border:0;background:transparent;color:var(--gold);font-weight:900;padding:0 0 12px;cursor:pointer}.auth-selected-role{margin:0 0 16px;padding:12px 14px;border:1px solid var(--line);border-radius:18px;background:var(--captcha-bg)}.auth-selected-role small{display:block;color:var(--gold);font-weight:900;letter-spacing:.09em;text-transform:uppercase}.auth-selected-role strong{display:block;margin-top:3px;color:var(--text);font-size:18px}.auth-selected-role span{display:block;margin-top:3px;color:var(--muted);line-height:1.45}
        .auth-otp-box{grid-template-columns:1fr 118px}.auth-otp-box em{display:block;margin-top:4px;color:var(--muted);font-style:normal;font-size:12px;line-height:1.4}.auth-otp-box input{grid-column:1/-1}.auth-otp-btn{border:0;border-radius:14px;background:linear-gradient(135deg,var(--gold),var(--gold2));color:#07172d;font-weight:900;padding:12px 10px;cursor:pointer}.auth-otp-btn:disabled{opacity:.65;cursor:not-allowed}
        .auth-otp-box [data-otp-inline]{display:none!important}
        .auth-otp-modal{position:fixed;inset:0;z-index:50;display:grid;place-items:center;padding:18px;background:rgba(3,8,18,.58);backdrop-filter:blur(12px)}.auth-otp-dialog{position:relative;width:min(390px,100%);border:1px solid var(--line);border-radius:28px;padding:24px;background:var(--card-bg);box-shadow:var(--shadow);animation:cardIn .28s ease both}.auth-otp-dialog p{margin:0;color:var(--gold);font-size:12px;font-weight:900;letter-spacing:.12em}.auth-otp-dialog h3{margin:8px 0 8px;font-family:"Playfair Display",serif;font-size:28px;color:var(--text)}.auth-otp-dialog span{display:block;color:var(--muted);line-height:1.55}.auth-otp-digits{display:grid;grid-template-columns:repeat(6,1fr);gap:8px;margin-top:16px}.auth-otp-digits input{width:100%;height:54px;border:1px solid rgba(120,138,166,.32);border-radius:16px;background:var(--field-bg);color:var(--field-text);font-size:24px;font-weight:900;text-align:center;outline:none}.auth-otp-digits input:focus{border-color:var(--gold);box-shadow:0 0 0 4px rgba(233,185,73,.13);transform:translateY(-1px)}.auth-otp-dialog small{display:block;margin-top:10px;color:var(--gold);font-weight:900}.auth-otp-dialog .auth-submit{margin-top:14px}.auth-otp-close{position:absolute;right:14px;top:14px;width:36px;height:36px;border:1px solid var(--line);border-radius:14px;background:rgba(255,255,255,.06);color:var(--text);font-size:22px;cursor:pointer}.auth-otp-help{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px}.auth-otp-help button{border:1px solid rgba(120,138,166,.32);border-radius:14px;background:transparent;color:var(--text);font-weight:900;padding:10px;cursor:pointer}@media(max-width:420px){.auth-otp-digits{gap:6px}.auth-otp-digits input{height:48px;border-radius:14px;font-size:21px}}
        .auth-submit{width:100%;margin-top:20px;border:0;border-radius:17px;padding:15px 18px;background:linear-gradient(135deg,var(--gold),var(--gold2));color:#07172d;font-weight:900;cursor:pointer;box-shadow:0 18px 42px rgba(233,185,73,.24)}.auth-submit:disabled{cursor:not-allowed;filter:grayscale(.35);opacity:.65}.auth-links{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:18px;color:var(--muted);font-size:14px}.auth-back{display:block;margin-top:18px;text-align:center;color:var(--muted);font-weight:800}
        @keyframes cardIn{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}@keyframes floatGlow{from{transform:scale(.95)}to{transform:scale(1.08)}}@media(max-width:900px){.auth-shell{grid-template-columns:1fr}.auth-hero{min-height:auto;padding-bottom:20px}.auth-main{padding-top:10px}}@media(max-width:560px){.auth-card{padding:24px 18px;border-radius:24px}.auth-captcha{grid-template-columns:1fr}.auth-logos img{width:48px;height:48px}.auth-links{display:grid}}
    </style>
</head>
<body>
    <div class="auth-shell">
        <section class="auth-hero">
            <div class="auth-hero-inner">
                <div class="auth-logos" aria-label="Logo kantor">
                    <img src="{{ asset('images/garuda_logo.png') }}" alt="Logo Garuda">
                    <img src="{{ asset('images/logo-ini-1.jpg') }}" alt="Logo INI">
                    <img src="{{ asset('images/PPAT.png') }}" alt="Logo PPAT">
                </div>
                <span class="auth-kicker">Kantor Notaris/PPAT</span>
                <h1>NI LUH PUTU SURYA MIRA YANTI, SH., M.Kn.</h1>
                <p class="auth-tagline">Notary Office Management System</p>
                <p style="margin-top:18px">Kelola berkas, dokumen, dan layanan kantor secara aman dan terintegrasi.</p>
            </div>
        </section>
        <main class="auth-main">
            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
