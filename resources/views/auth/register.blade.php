@extends('layouts.auth', ['title' => 'Register NOMS'])

@section('content')
    <section class="auth-card">
        <h2>Register Akun</h2>
        <p>Pilih jenis akun sesuai kebutuhan. Staff menunggu persetujuan Notaris, dan akun Notaris hanya dapat dibuat satu kali.</p>

        @if ($errors->any())
            <div class="auth-alert">{{ $errors->first() }}</div>
        @endif

        <div class="auth-register-choice" data-register-choice>
            <div class="auth-role-picker" data-role-picker>
                <span>Daftar sebagai</span>
                <button type="button" data-choose-register-role="user">
                    <b>Klien / User</b>
                    <small>Untuk mengajukan berkas dan memantau proses.</small>
                </button>
                <button type="button" data-choose-register-role="staff">
                    <b>Staff</b>
                    <small>Pegawai kantor, membutuhkan persetujuan Notaris.</small>
                </button>
                @unless($notaryExists)
                    <button type="button" data-choose-register-role="notary">
                        <b>Notaris</b>
                        <small>Akun utama Notaris, hanya satu kali daftar.</small>
                    </button>
                @else
                    <div class="auth-role-note">Akun Notaris sudah tersedia, jadi pilihan register Notaris disembunyikan.</div>
                @endunless
            </div>
        </div>

        <form method="POST" action="{{ route('register.store') }}" data-register-form hidden>
            @csrf
            <input type="hidden" name="role" value="{{ old('role') }}" data-selected-register-role>
            <button type="button" class="auth-role-back" data-register-back>← Pilih jenis akun lain</button>
            <div class="auth-selected-role">
                <small>Register sebagai</small>
                <strong data-selected-register-label>Klien / User</strong>
                <span data-selected-register-desc>Untuk mengajukan berkas dan memantau proses.</span>
            </div>
            @error('role')<small class="auth-error">{{ $message }}</small>@enderror
            <label class="auth-field">
                <span>Nama lengkap</span>
                <input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus>
                @error('name')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <label class="auth-field">
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                @error('email')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <label class="auth-field" data-phone-field>
                <span>Nomor WhatsApp</span>
                <input type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel" required>
                @error('phone')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <label class="auth-field" data-staff-position hidden>
                <span>Jabatan / Posisi Staff</span>
                <input type="text" name="position" value="{{ old('position') }}" autocomplete="organization-title">
                @error('position')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <label class="auth-field">
                <span>Password</span>
                <input type="password" name="password" autocomplete="new-password" required>
                @error('password')<small class="auth-error">{{ $message }}</small>@enderror
            </label>
            <label class="auth-field">
                <span>Konfirmasi Password</span>
                <input type="password" name="password_confirmation" autocomplete="new-password" required>
            </label>
            <div class="auth-captcha auth-otp-box" data-otp-box hidden>
                <div>
                    <small data-otp-message>Verifikasi WhatsApp</small>
                </div>
                <button type="button" class="auth-otp-btn" data-send-register-otp>Kirim OTP</button>
                <input type="text" name="otp_code" inputmode="numeric" maxlength="6" placeholder="6 digit OTP" data-otp-inline required readonly>
            </div>
            @error('otp_code')<small class="auth-error">{{ $message }}</small>@enderror
            <button class="auth-submit" type="submit">Register</button>
        </form>

        <div class="auth-links">
            <span>Sudah punya akun? <a href="{{ route('login') }}">Login</a></span>
        </div>
        <a class="auth-back" href="{{ route('public.home') }}">Kembali ke halaman public</a>
    </section>

    <div class="auth-otp-modal" data-otp-modal hidden>
        <div class="auth-otp-dialog">
            <button type="button" class="auth-otp-close" data-close-otp>&times;</button>
            <p>VERIFIKASI WHATSAPP</p>
            <h3>Masukkan Kode OTP</h3>
            <span data-otp-modal-message>Kode OTP dikirim ke nomor WhatsApp Anda.</span>
            <div class="auth-otp-digits" data-otp-digits>
                <input type="text" inputmode="numeric" maxlength="1" aria-label="Digit OTP 1">
                <input type="text" inputmode="numeric" maxlength="1" aria-label="Digit OTP 2">
                <input type="text" inputmode="numeric" maxlength="1" aria-label="Digit OTP 3">
                <input type="text" inputmode="numeric" maxlength="1" aria-label="Digit OTP 4">
                <input type="text" inputmode="numeric" maxlength="1" aria-label="Digit OTP 5">
                <input type="text" inputmode="numeric" maxlength="1" aria-label="Digit OTP 6">
            </div>
            <small data-otp-countdown>Sisa waktu 02:00</small>
            <button type="button" class="auth-submit" data-confirm-otp>Gunakan OTP</button>
            <div class="auth-otp-help">
                <button type="button" data-resend-otp>Kirim OTP ulang</button>
                <button type="button" data-check-phone>Periksa nomor HP</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const position = document.querySelector('[data-staff-position]');
            const choice = document.querySelector('[data-register-choice]');
            const form = document.querySelector('[data-register-form]');
            const roleInput = document.querySelector('[data-selected-register-role]');
            const roleLabel = document.querySelector('[data-selected-register-label]');
            const roleDesc = document.querySelector('[data-selected-register-desc]');
            const phoneInput = document.querySelector('input[name="phone"]');
            const phoneField = document.querySelector('[data-phone-field]');
            const choiceButtons = [...document.querySelectorAll('[data-choose-register-role]')];
            const otpButton = document.querySelector('[data-send-register-otp]');
            const otpMessage = document.querySelector('[data-otp-message]');
            const otpInline = document.querySelector('[data-otp-inline]');
            const otpBox = document.querySelector('[data-otp-box]');
            const otpModal = document.querySelector('[data-otp-modal]');
            const otpDigitBox = document.querySelector('[data-otp-digits]');
            const otpDigitInputs = [...document.querySelectorAll('[data-otp-digits] input')];
            const otpModalMessage = document.querySelector('[data-otp-modal-message]');
            const otpCountdown = document.querySelector('[data-otp-countdown]');
            const otpConfirm = document.querySelector('[data-confirm-otp]');
            const otpClose = document.querySelector('[data-close-otp]');
            const otpResend = document.querySelector('[data-resend-otp]');
            const phoneCheck = document.querySelector('[data-check-phone]');
            let otpTimer = null;
            let otpSeconds = 0;
            const roleCopy = {
                user: ['Klien / User', 'Untuk mengajukan berkas dan memantau proses.'],
                staff: ['Staff', 'Pegawai kantor, membutuhkan persetujuan Notaris.'],
                notary: ['Notaris', 'Akun utama Notaris, hanya satu kali daftar.'],
            };

            const formatTime = (seconds) => {
                const minute = String(Math.floor(seconds / 60)).padStart(2, '0');
                const rest = String(seconds % 60).padStart(2, '0');
                return `${minute}:${rest}`;
            };

            const stopTimer = () => {
                if (otpTimer) clearInterval(otpTimer);
                otpTimer = null;
            };

            const startOtpTimer = () => {
                stopTimer();
                otpSeconds = 120;
                if (otpCountdown) otpCountdown.textContent = `Sisa waktu ${formatTime(otpSeconds)}`;
                if (otpConfirm) otpConfirm.disabled = false;
                otpTimer = setInterval(() => {
                    otpSeconds -= 1;
                    if (otpCountdown) otpCountdown.textContent = `Sisa waktu ${formatTime(Math.max(otpSeconds, 0))}`;
                    if (otpSeconds <= 0) {
                        stopTimer();
                        if (otpConfirm) otpConfirm.disabled = true;
                        if (otpCountdown) otpCountdown.textContent = 'Waktu OTP habis. Kirim ulang atau periksa nomor HP.';
                    }
                }, 1000);
            };

            const openOtpModal = (message) => {
                if (!otpModal) return;
                if (otpModalMessage) otpModalMessage.textContent = message || 'Kode OTP dikirim ke nomor WhatsApp Anda.';
                otpModal.hidden = false;
                otpDigitInputs.forEach((input) => input.value = '');
                otpDigitInputs[0]?.focus();
                startOtpTimer();
            };

            const closeOtpModal = () => {
                if (!otpModal) return;
                otpModal.hidden = true;
            };

            const requestOtp = async () => {
                const phone = phoneInput?.value.trim();
                const email = form?.querySelector('input[name="email"]')?.value.trim();
                const role = roleInput?.value || 'user';

                if (!phone) {
                    syncOtpVisibility();
                    phoneInput?.focus();
                    return;
                }

                otpButton.disabled = true;
                if (otpMessage) otpMessage.textContent = 'Verifikasi WhatsApp';

                try {
                    const response = await fetch('{{ route('register.send-otp') }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ phone, email, role }),
                    });
                    const payload = await response.json();
                    const message = payload.message || 'OTP berhasil dikirim. Masukkan kode dalam 2 menit.';
                    if (otpMessage) otpMessage.textContent = 'Verifikasi WhatsApp';
                    openOtpModal(message);
                } catch (error) {
                    if (otpMessage) otpMessage.textContent = 'Verifikasi WhatsApp';
                } finally {
                    setTimeout(() => {
                        otpButton.disabled = false;
                    }, 2500);
                }
            };

            const openForm = (role) => {
                if (!roleInput || !form || !choice) return;
                roleInput.value = role;
                form.hidden = false;
                choice.hidden = true;
                if (roleLabel) roleLabel.textContent = roleCopy[role]?.[0] || 'Klien / User';
                if (roleDesc) roleDesc.textContent = roleCopy[role]?.[1] || '';
                sync();
                form.querySelector('input[name="name"]')?.focus();
            };

            const openChoice = () => {
                if (!form || !choice) return;
                form.hidden = true;
                choice.hidden = false;
            };

            const sync = () => {
                const selected = roleInput?.value || '';
                if (!position) return;
                const positionInput = position.querySelector('input');
                const phoneRequired = selected !== 'staff';
                position.hidden = selected !== 'staff';
                position.style.display = selected === 'staff' ? 'grid' : 'none';
                if (positionInput) {
                    positionInput.required = selected === 'staff';
                    positionInput.disabled = selected !== 'staff';
                    if (selected !== 'staff') positionInput.value = '';
                }
                if (phoneField && phoneInput) {
                    phoneField.hidden = !phoneRequired;
                    phoneField.style.display = phoneRequired ? 'grid' : 'none';
                    phoneInput.required = phoneRequired;
                    phoneInput.disabled = !phoneRequired;
                    if (!phoneRequired) phoneInput.value = '';
                }
                syncOtpVisibility();
            };

            const syncOtpVisibility = () => {
                if (!otpBox) return;
                if (roleInput?.value === 'staff') {
                    otpBox.hidden = true;
                    otpBox.style.display = 'none';
                    if (otpInline) otpInline.value = '';
                    return;
                }
                const hasPhone = Boolean(phoneInput?.value.trim());
                otpBox.hidden = !hasPhone;
                otpBox.style.display = hasPhone ? 'grid' : 'none';
                if (otpMessage) otpMessage.textContent = 'Verifikasi WhatsApp';
            };

            choiceButtons.forEach((button) => button.addEventListener('click', () => openForm(button.dataset.chooseRegisterRole)));
            document.querySelector('[data-register-back]')?.addEventListener('click', openChoice);
            otpButton?.addEventListener('click', requestOtp);
            otpResend?.addEventListener('click', requestOtp);
            otpClose?.addEventListener('click', closeOtpModal);
            phoneCheck?.addEventListener('click', () => {
                closeOtpModal();
                phoneInput?.focus();
            });
            otpConfirm?.addEventListener('click', () => {
                const value = otpDigitInputs.map((input) => input.value).join('').replace(/\D/g, '').slice(0, 6);
                if (value.length !== 6) {
                    if (otpCountdown) otpCountdown.textContent = 'Masukkan 6 digit kode OTP terlebih dahulu.';
                    return;
                }
                if (otpInline) otpInline.value = value;
                if (otpMessage) otpMessage.textContent = 'Verifikasi WhatsApp';
                closeOtpModal();
            });
            phoneInput?.addEventListener('input', syncOtpVisibility);
            otpDigitBox?.addEventListener('input', (event) => {
                const input = event.target;
                if (!(input instanceof HTMLInputElement)) return;
                input.value = input.value.replace(/\D/g, '').slice(-1);
                if (input.value) {
                    const index = otpDigitInputs.indexOf(input);
                    otpDigitInputs[index + 1]?.focus();
                }
            });
            otpDigitBox?.addEventListener('keydown', (event) => {
                const input = event.target;
                if (!(input instanceof HTMLInputElement)) return;
                if (event.key === 'Backspace' && !input.value) {
                    const index = otpDigitInputs.indexOf(input);
                    otpDigitInputs[index - 1]?.focus();
                }
            });
            otpDigitBox?.addEventListener('paste', (event) => {
                event.preventDefault();
                const pasted = (event.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 6);
                pasted.split('').forEach((digit, index) => {
                    if (otpDigitInputs[index]) otpDigitInputs[index].value = digit;
                });
                otpDigitInputs[Math.min(pasted.length, 5)]?.focus();
            });
            @if(old('role'))
                openForm(@json(old('role')));
            @else
                openChoice();
            @endif
            syncOtpVisibility();
        })();
    </script>
@endpush
