# Staging Deployment Runbook NOMS v1.0.0-rc.1

Dokumen ini untuk staging/internal RC, bukan production. Jangan gunakan database kantor asli, dokumen client asli, atau credential production.

## Database

Gunakan database baru, misalnya:

```text
notaris_ppat_staging
notaris_ppat_restore_test
```

Jangan gunakan `notaris_ppat` development. User database staging sebaiknya bukan `root` dan hanya diberi privilege minimum untuk schema staging.

## Clean Install

```bash
git clone <repo> noms-staging-test
cd noms-staging-test
composer install --no-interaction --prefer-dist
npm ci
npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=StagingDemoSeeder --force
php artisan optimize:clear
php artisan test
```

Seeder staging membutuhkan:

```env
NOMS_STAGING_DEMO_PASSWORD=buat-password-kuat-sendiri
```

Jika `APP_ENV=production`, `StagingDemoSeeder` tidak membuat data.

## Konfigurasi Production-Like

```env
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://staging.example.test
LOG_LEVEL=warning
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
NOMS_PDF_EXPORT_MAX_ENTRIES=500
NOMS_XLSX_EXPORT_MAX_ENTRIES=1000
REPERTORIUM_PPAT_TEMPLATE_APPROVED=false
```

Jika staging lokal masih HTTP, `SESSION_SECURE_COOKIE=false` hanya boleh dipakai untuk simulasi lokal. Staging server HTTPS harus memakai `true`.

## Readiness

```bash
php artisan noms:check-production-readiness
```

Target staging server:

- `0 BLOCKED`
- Tidak ada warning untuk debug, auth/session, private storage, backup, atau dependency security.
- Warning PPAT boleh tersisa jika template PPAT belum disetujui dan fitur final tetap diblokir.

## Backup dan Restore

Backup staging harus private dan tidak masuk Git. Restore pertama wajib dry-run. Restore apply hanya boleh ke database kedua `notaris_ppat_restore_test`.

Perintah dry-run yang tersedia saat ini:

```bash
php artisan noms:restore-backup-dry-run <backup-id-atau-uuid>
```

Catat hash, ukuran, jumlah record, dan hasil verifikasi foreign key pada database restore test.

## Health Check

Uji halaman:

```text
/
/login
/register
/tracking
/dashboard/user
/dashboard/admin
/dashboard/notaris
/profile
/profile/sessions
/dashboard/notaris/audit-trails
/dashboard/admin/repertorium
```

Pastikan tidak ada error 500, stack trace, dokumen private public, atau authorization bocor.
