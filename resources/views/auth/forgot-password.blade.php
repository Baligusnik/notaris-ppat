@extends('layouts.auth', ['title' => 'Lupa Password NOMS'])

@section('content')
    <section class="auth-card">
        <h2>Lupa Password</h2>
        <p>Masukkan email atau username. Jika akun cocok, tautan reset password akan dikirim ke email terdaftar.</p>

        @if (session('recovery_status'))
            <div class="auth-alert ok">{{ session('recovery_status') }}</div>
        @endif
        @if (session('recovery_warning'))
            <div class="auth-alert warn">{{ session('recovery_warning') }}</div>
        @endif
        @if ($errors->any())
            <div class="auth-alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('forgot.password.submit') }}">
            @csrf
            <label class="auth-field">
                <span>Email / Username</span>
                <input type="text" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus>
                @error('login')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <button class="auth-submit" type="submit">Kirim Link Reset</button>
        </form>

        <div class="auth-links">
            <a href="{{ route('forgot.account') }}">Lupa akun?</a>
            <a href="{{ route('login') }}">Kembali login</a>
        </div>
        <a class="auth-back" href="{{ route('public.home') }}">Kembali ke halaman public</a>
    </section>
@endsection
