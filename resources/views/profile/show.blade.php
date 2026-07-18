<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil Akun</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; color: #10233f; background: #f6f8fb; }
        main { max-width: 720px; margin: 0 auto; padding: 28px 18px; }
        section { background: #fff; border: 1px solid #dde6f2; border-radius: 10px; padding: 18px; margin-bottom: 16px; }
        label { display: grid; gap: 6px; margin-bottom: 12px; }
        input { padding: 10px 12px; border: 1px solid #cdd7e6; border-radius: 8px; }
        button { padding: 10px 14px; border: 0; border-radius: 8px; background: #083a70; color: #fff; cursor: pointer; }
        .flash { background: #e9f7ef; border-color: #bbe3c8; }
    </style>
</head>
<body>
<main>
    <section>
        <a href="{{ $user->hasRole('notary') ? route('notaris.dashboard') : ($user->hasRole('user') ? route('user.dashboard') : route('admin.dashboard')) }}">Kembali ke Dashboard</a>
        <h1>Profil Akun</h1>
        <p>Email dan role tidak dapat diubah dari halaman profil dasar.</p>
        <p><a href="{{ route('profile.sessions.index') }}">Kelola perangkat aktif</a></p>
    </section>

    @if(session('profile_message'))
        <section class="flash">{{ session('profile_message') }}</section>
    @endif

    <section>
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PATCH')
            <label>Nama<input name="name" value="{{ old('name', $user->name) }}" required></label>
            <label>Nomor HP<input name="phone" value="{{ old('phone', $user->phone) }}"></label>
            <label>Email<input value="{{ $user->email }}" disabled></label>
            <label>Role<input value="{{ $user->role }}" disabled></label>
            <button type="submit">Simpan Profil</button>
        </form>
    </section>

    <section>
        <form method="POST" action="{{ route('profile.password.update') }}">
            @csrf
            @method('PUT')
            <label>Password Saat Ini<input name="current_password" type="password" required></label>
            <label>Password Baru<input name="password" type="password" required></label>
            <label>Konfirmasi Password Baru<input name="password_confirmation" type="password" required></label>
            <button type="submit">Ubah Password</button>
        </form>
    </section>
</main>
</body>
</html>
