@extends('layouts.auth', ['title' => 'Masuk ke NOMS'])

@section('content')
    <section class="auth-card">
        <h2>Masuk ke NOMS</h2>
        <p>Gunakan akun yang terdaftar dan terverifikasi oleh sistem kantor.</p>

        @if (session('registered'))
            <div class="auth-alert ok">{{ session('registered') }}</div>
        @endif
        @if (session('login_warning'))
            <div class="auth-alert warn" data-cooldown-message>{{ session('login_warning') }}</div>
        @endif
        @if ($errors->any())
            <div class="auth-alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" data-cooldown-seconds="{{ $cooldown }}">
            @csrf
            <label class="auth-field">
                <span>Email / Username</span>
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                @error('email')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <label class="auth-field">
                <span>Password</span>
                <div class="auth-password-wrap">
                    <input id="login_password" type="password" name="password" autocomplete="current-password" required>
                    <button class="auth-password-toggle" type="button" data-toggle-password="login_password" aria-label="Lihat password" aria-pressed="false">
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
                @error('password')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <div class="auth-captcha">
                <div>
                    <small>Captcha keamanan</small>
                    <strong>{{ $captcha['question'] }}</strong>
                </div>
                <input type="number" name="captcha_answer" placeholder="Jawaban" required>
            </div>
            @error('captcha_answer')<small class="auth-error">{{ $message }}</small>@enderror
            <button class="auth-submit" type="submit" data-auth-submit @if($cooldown > 0) disabled @endif>Masuk</button>
        </form>

        <div class="auth-links">
            <span>Belum punya akun? <a href="{{ route('register') }}">Register</a></span>
            <a href="{{ route('forgot.account') }}">Lupa akun?</a>
            <a href="{{ route('forgot.password') }}">Lupa password?</a>
        </div>
        <a class="auth-back" href="{{ route('public.home') }}">Kembali ke halaman public</a>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            document.addEventListener('click', (event) => {
                const toggle = event.target.closest('[data-toggle-password]');
                if (! toggle) return;
                const input = document.getElementById(toggle.dataset.togglePassword);
                if (! input) return;
                const isVisible = input.type === 'text';
                input.type = isVisible ? 'password' : 'text';
                toggle.classList.toggle('is-visible', ! isVisible);
                toggle.setAttribute('aria-pressed', String(! isVisible));
                toggle.setAttribute('aria-label', isVisible ? 'Lihat password' : 'Sembunyikan password');
            });

            const form = document.querySelector('[data-cooldown-seconds]');
            if (!form) return;
            let seconds = Number(form.dataset.cooldownSeconds || 0);
            const button = document.querySelector('[data-auth-submit]');
            const message = document.querySelector('[data-cooldown-message]');
            const format = (value) => `Terlalu banyak percobaan login. Silakan coba kembali dalam ${Math.floor(value / 60)} menit ${value % 60} detik.`;
            if (seconds > 0 && button) {
                button.disabled = true;
                const timer = setInterval(() => {
                    seconds -= 1;
                    if (message) message.textContent = format(Math.max(seconds, 0));
                    if (seconds <= 0) {
                        clearInterval(timer);
                        button.disabled = false;
                        if (message) message.textContent = 'Silakan coba login kembali.';
                    }
                }, 1000);
            }
        })();
    </script>
@endpush
