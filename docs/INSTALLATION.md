# Installation

Panduan ini untuk development/staging. Jangan menggunakan credential contoh di production.

## Langkah

```bash
composer install
npm install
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

Seeder demo hanya boleh dipakai di local/testing. `DefaultUserSeeder` memiliki guard production dan tidak membuat akun default di production kecuali environment secara eksplisit mengizinkan.

## Verifikasi

```bash
php artisan optimize:clear
php artisan migrate:status
php artisan route:list
php artisan test
```
