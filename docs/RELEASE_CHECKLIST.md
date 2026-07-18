# Release Checklist NOMS v1.0.0-rc.1

Keputusan sementara: `READY WITH CONDITIONS`.

## Code

- [x] Working tree awal bersih.
- [x] Route controller utama tersedia.
- [x] Security headers tersedia.
- [x] Tidak ada API Flutter.
- [x] Static audit final RC dijalankan untuk tracked files.
- [ ] Review manual production tetap wajib sebelum go-live.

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
- [x] Patch dependency medium advisory Guzzle/PSR-7 selesai lewat targeted Composer update.
- [x] `composer audit` wajib bersih sebelum RC ditutup.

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
- [x] Paket UAT role client/staff-admin/notaris tersedia.

## Deployment

- [ ] `.env` production disiapkan.
- [ ] Database backup dilakukan.
- [ ] `composer install --no-dev --optimize-autoloader`.
- [x] `npm run build`.
- [x] `package-lock.json` tersedia dan `npm audit` dapat berjalan.
- [x] `npm ci` diverifikasi pada clean temp workspace karena `node_modules` lokal Windows mengunci file native Tailwind setelah build.
- [ ] `php artisan config:cache route:cache view:cache`.
- [ ] Queue worker dan scheduler aktif.
- [ ] Permission storage/bootstrap/cache dicek.
- [ ] Health check dan rollback plan disiapkan.

## RC 7C Gate

- [x] `php artisan noms:check-production-readiness` tersedia.
- [x] `php artisan noms:stress-renderers` tersedia.
- [x] `php artisan noms:calculate-uat-results docs/uat/UAT_RESULT_TEMPLATE.csv` tersedia.
- [x] Batas awal export terdokumentasi: PDF 500 row, XLSX 1000 row.
- [ ] UAT nyata dari pengguna kantor belum diisi.
- [ ] PPAT template belum disetujui final oleh pihak berwenang.
