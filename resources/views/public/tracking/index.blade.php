<!DOCTYPE html>
<html lang="id" data-lang="id" data-view="desktop">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tracking Berkas - Kantor Notaris/PPAT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/public-home.css') }}?v={{ filemtime(public_path('css/public-home.css')) }}">
    <style>
        .tracking-page-shell{min-height:62vh}
        .tracking-page-card{max-width:760px;margin:0 auto}
        .tracking-page-card .form-shell{padding:28px}
        .tracking-help{margin:18px 0 0;color:var(--muted);line-height:1.7}
        .tracking-back{margin-top:18px;display:flex;justify-content:center}
    </style>
</head>
<body>
    <x-public.header />
    <x-public.settings-menu />

    <main id="tracking" class="section tracking-page-shell">
        <div class="section-heading">
            <p>Tracking Berkas</p>
            <h2>Cek Status Pengajuan</h2>
            <span>Masukkan kode tracking atau nomor registrasi berkas untuk melihat progres tanpa login.</span>
        </div>

        <section class="tracking-page-card">
            <div class="form-shell">
                <form method="POST" action="{{ route('public.tracking.search') }}" class="inline-form">
                    @csrf
                    <label>
                        Kode tracking / nomor registrasi
                        <input name="tracking_code" value="{{ old('tracking_code') }}" placeholder="Masukkan kode tracking atau nomor registrasi" autofocus>
                    </label>
                    <button class="primary-btn" type="submit">Cek Status</button>
                </form>

                @error('tracking_code')
                    <p class="error">{{ $message }}</p>
                @enderror

                <p class="tracking-help">
                    Kode tracking diberikan saat pengajuan tersimpan. Jika kode tidak ditemukan, periksa kembali penulisan kode atau hubungi kantor pada jam pelayanan.
                </p>
            </div>

            <div class="tracking-back">
                <a class="secondary-btn" href="{{ route('public.home') }}">Kembali ke Beranda</a>
            </div>
        </section>
    </main>

    <x-public.footer />
    <script src="{{ asset('js/public-home.js') }}?v={{ filemtime(public_path('js/public-home.js')) }}" defer></script>
</body>
</html>
