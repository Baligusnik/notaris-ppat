@extends('layouts.auth', ['title' => 'Lupa Akun NOMS'])

@section('content')
    <section class="auth-card">
        <h2>Lupa Akun</h2>
        <p>Gunakan nomor WhatsApp atau email alternatif untuk meminta informasi akun secara aman.</p>

        @if (session('recovery_status'))
            <div class="auth-alert ok">{{ session('recovery_status') }}</div>
        @endif
        @if (session('recovery_warning'))
            <div class="auth-alert warn">{{ session('recovery_warning') }}</div>
        @endif
        @if ($errors->any())
            <div class="auth-alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('forgot.account.submit') }}">
            @csrf
            <label class="auth-field">
                <span>Nomor WhatsApp</span>
                <input type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel" autofocus>
                @error('phone')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <label class="auth-field">
                <span>Email Alternatif</span>
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="email">
                @error('email')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <button class="auth-submit" type="submit">Kirim Info Pemulihan</button>
        </form>

        <div class="auth-links">
            <a href="{{ route('forgot.password') }}">Lupa password?</a>
            <a href="{{ route('login') }}">Kembali login</a>
        </div>
        <a class="auth-back" href="{{ route('public.home') }}">Kembali ke halaman public</a>
    </section>
@endsection
