# Release Checklist NOMS v1.0.0-rc.1

Keputusan sementara: `READY WITH CONDITIONS`.

## Code

- [x] Working tree awal bersih.
- [x] Route controller utama tersedia.
- [x] Security headers tersedia.
- [x] Tidak ada API Flutter.
- [ ] Static audit final harus ditinjau manual sebelum production.

## Database

- [x] Semua migration baseline `Ran`.
- [x] `service_code = NULL` legacy tetap 25.
- [x] Repertorium legacy tanpa periode tetap 4.
- [x] Tidak ada data legacy dihapus.
- [ ] Backup production wajib dibuat sebelum deployment/staging data nyata.

## Security

- [x] Private document route.
- [x] Session/device backend.
- [x] Rate limit tracking/export/download.
- [x] Error page aman.
- [x] Restore dry-run tersedia.
- [ ] CSP masih memakai `unsafe-inline` karena dashboard legacy.
- [ ] Review `.env` production wajib dilakukan manual.
- [ ] Patch dependency medium advisory Guzzle/PSR-7 perlu dievaluasi.

## Functionality

- [x] Client detail mandiri.
- [x] Staff/admin operational flow tersedia.
- [x] Notaris monitoring dan approval tersedia.
- [x] Repertorium/export tersedia.
- [x] Notification dan audit tersedia.
- [ ] Social login belum aktif.
- [ ] Pembayaran belum tersedia.
- [ ] Chat real-time belum tersedia.
- [ ] Template PPAT belum final-approved.

## Documentation

- [x] README.
- [x] Installation.
- [x] Configuration.
- [x] User guides.
- [x] Maintenance.
- [x] Backup/Restore.
- [x] Security.
- [x] Testing, Black Box, UAT.
- [x] Release checklist.

## Deployment

- [ ] `.env` production disiapkan.
- [ ] Database backup dilakukan.
- [ ] `composer install --no-dev --optimize-autoloader`.
- [ ] `npm run build`.
- [ ] `package-lock.json`/dependency frontend perlu disiapkan agar `npm audit` dapat berjalan.
- [ ] `php artisan config:cache route:cache view:cache`.
- [ ] Queue worker dan scheduler aktif.
- [ ] Permission storage/bootstrap/cache dicek.
- [ ] Health check dan rollback plan disiapkan.
