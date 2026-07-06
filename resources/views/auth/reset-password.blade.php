@extends('layouts.auth', ['title' => 'Reset Password NOMS'])

@section('content')
    <section class="auth-card">
        <h2>Reset Password</h2>
        <p>Buat password baru untuk akun Anda. Link reset hanya berlaku 30 menit dan satu kali pakai.</p>

        @if (session('recovery_warning'))
            <div class="auth-alert warn">{{ session('recovery_warning') }}</div>
        @endif
        @if ($errors->any())
            <div class="auth-alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="auth-field">
                <span>Password Baru</span>
                <input type="password" name="password" autocomplete="new-password" required autofocus>
                @error('password')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <label class="auth-field">
                <span>Konfirmasi Password</span>
                <input type="password" name="password_confirmation" autocomplete="new-password" required>
            </label>
            <div class="auth-captcha">
                <div>
                    <small>Captcha keamanan</small>
                    <strong>{{ $captcha['question'] }}</strong>
                </div>
                <input type="number" name="captcha_answer" placeholder="Jawaban" required>
            </div>
            @error('captcha_answer')<small class="auth-error">{{ $message }}</small>@enderror
            <button class="auth-submit" type="submit">Simpan Password Baru</button>
        </form>

        <div class="auth-links">
            <a href="{{ route('forgot.password') }}">Minta link baru</a>
            <a href="{{ route('login') }}">Kembali login</a>
        </div>
    </section>
@endsection
