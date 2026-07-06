<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Sedang Maintenance</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(circle at top,#16365d,#061425 48%,#020711);color:#eef4ff;font-family:Inter,system-ui,sans-serif}
        main{width:min(520px,100%);text-align:center;border:1px solid rgba(229,173,50,.35);border-radius:30px;padding:34px 26px;background:rgba(10,22,39,.92);box-shadow:0 30px 90px rgba(0,0,0,.45)}
        b{display:inline-grid;place-items:center;width:78px;height:78px;border-radius:24px;background:linear-gradient(135deg,#e5ad32,#c9861c);color:#061425;font-size:34px}
        h1{font-size:34px;margin:18px 0 10px}p{color:#cbd8ec;line-height:1.65}a{display:inline-flex;margin-top:12px;min-height:44px;align-items:center;justify-content:center;border-radius:14px;padding:0 18px;background:#e5ad32;color:#061425;text-decoration:none;font-weight:900}
    </style>
</head>
<body>
    <main>
        <b>!</b>
        <h1>Sistem Sedang Dalam Mode Darurat</h1>
        <p>Akses pengguna sementara dibatasi untuk menjaga keamanan data. Silakan coba kembali setelah admin menyelesaikan pemeriksaan sistem.</p>
        <a href="{{ route('public.home') }}">Kembali ke Halaman Utama</a>
    </main>
</body>
</html>
