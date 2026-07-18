# NOMS - Notary Office Management System

NOMS adalah sistem informasi administrasi Notaris/PPAT berbasis Laravel untuk mengelola pengajuan berkas client, progress layanan, dokumen privat, appointment, repertorium, audit trail, maintenance, backup, dan laporan operasional.

Status kandidat: `NOMS v1.0.0-rc.1`.

## Fitur Utama

- Public home dan tracking berkas tanpa login.
- Login/register dengan role client, staff, admin, dan notary.
- Pengajuan berkas dinamis dengan data pihak, transaksi, dokumen, dan workflow layanan.
- Dashboard client, staff/admin, dan notaris.
- Progress berkas dengan catatan publik/internal terpisah.
- Permintaan dokumen tambahan dan verifikasi dokumen.
- Private document storage dengan preview/download terotorisasi.
- Appointment, jadwal alternatif, cancel, reject, dan complete.
- Repertorium digital, periode bulanan, lock/unlock, export PDF/XLSX, dan laporan NIHIL.
- Notifikasi database dan audit trail.
- Maintenance Center dengan re-authentication, backup, dan restore dry-run.
- Session/device management berbasis database session.

## Requirement

- PHP 8.4 atau kompatibel dengan constraint Composer project.
- Composer 2.x.
- Node.js dan npm.
- MySQL/MariaDB untuk development/production.
- Ekstensi PHP umum Laravel, termasuk PDO, mbstring, openssl, fileinfo, dan zip jika ingin archive ZIP.

## Instalasi Singkat

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Detail lengkap ada di [docs/INSTALLATION.md](docs/INSTALLATION.md).

## Testing

```bash
php artisan optimize:clear
php artisan migrate:status
php artisan route:list
php artisan test
php artisan noms:audit-status-values
php artisan noms:audit-repertorium-data
composer audit
composer check-platform-reqs
npm ci
npm run build
npm audit
php artisan noms:check-production-readiness
```

Jangan menjalankan `migrate:fresh`, `db:wipe`, restore apply, atau dependency auto-fix pada database/project utama tanpa izin eksplisit.

## Role

- `client`/`user`: membuat pengajuan, melihat status, upload dokumen tambahan, appointment.
- `staff`: operasional berkas, progress, dokumen, appointment, repertorium sesuai kewenangan.
- `admin`: monitoring dan operasional kantor.
- `notary`: pemilik/pengawas sistem, approval staff, audit, repertorium period, maintenance.

## Catatan Keamanan

- Dokumen sensitif disimpan di private storage dan diakses melalui route terotorisasi.
- Tracking publik tidak menampilkan dokumen pribadi, catatan internal, atau metadata staff.
- Session aktif dikelola dari tabel `sessions`; session ID asli tidak ditampilkan.
- `.env`, backup, log, dokumen user, screenshot sensitif, PDF/XLSX export, dan file private tidak boleh masuk Git.

## Staging dan CI

- Runbook staging: [docs/STAGING_DEPLOYMENT.md](docs/STAGING_DEPLOYMENT.md).
- Paket UAT: [docs/uat](docs/uat).
- Repository audit: [docs/REPOSITORY_AUDIT.md](docs/REPOSITORY_AUDIT.md).
- CI minimal GitHub Actions tersedia di `.github/workflows/ci.yml`.
- Seeder staging dummy: `php artisan db:seed --class=StagingDemoSeeder --force` dengan `NOMS_STAGING_DEMO_PASSWORD` pada `.env` staging.

## Known Issues RC

- Template PPAT belum divalidasi final.
- Empat data repertorium legacy belum dimigrasikan ke periode.
- Dua puluh lima pengajuan legacy belum memiliki `service_code`.
- Social login belum aktif penuh.
- Pembayaran belum tersedia.
- Chat real-time belum tersedia.
- Renderer PDF/XLSX internal memiliki batas pengujian yang harus dicatat.
- `resources/views/user/dashboard.blade.php` masih non-UTF8 dan belum dikonversi.
