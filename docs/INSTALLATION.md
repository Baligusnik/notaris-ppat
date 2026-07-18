# Installation

Panduan ini untuk development/staging. Jangan menggunakan credential contoh di production.

## Langkah

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

## Database

Gunakan database development/local yang jelas, misalnya `notaris_ppat`. Hindari menjalankan `migrate:fresh`, `db:wipe`, atau restore apply pada database utama tanpa approval eksplisit.

## Storage

Dokumen pengajuan disimpan di disk `private`. Public storage hanya untuk asset yang memang tidak sensitif. Jangan memindahkan dokumen client ke `public/storage`.

## Seeder Development

Seeder demo hanya boleh dipakai di local/testing. `DefaultUserSeeder` memiliki guard production dan tidak membuat akun default di production kecuali environment secara eksplisit mengizinkan. Untuk staging, set `DEFAULT_USER_PASSWORD` jika seeder default benar-benar diperlukan.

## Seeder Staging

Untuk staging yang memakai data dummy representatif:

```bash
php artisan db:seed --class=StagingDemoSeeder --force
```

Set environment:

```env
NOMS_STAGING_DEMO_PASSWORD=buat-password-kuat-sendiri
```

Seeder ini tidak berjalan di `production`. Jangan memakai akun demo/password lemah pada staging publik.

## Verifikasi

```bash
php artisan optimize:clear
php artisan migrate:status
php artisan route:list
php artisan test
```

## Troubleshooting Windows File Lock

Jika `npm ci` gagal karena file native Tailwind/Vite terkunci:

1. Tutup dev server Laravel/Vite.
2. Tutup editor atau terminal yang masih memakai proses Node.
3. Periksa Task Manager untuk proses `node.exe`.
4. Hapus `node_modules` hanya setelah proses berhenti.
5. Jalankan `npm ci`.
6. Gunakan clean temporary workspace jika path lama bermasalah.
7. Hindari memaksa hapus file yang sedang dipakai.
8. Hindari shell/path yang salah mengolah karakter `&`.

CI/staging sebaiknya selalu memakai clean workspace.
