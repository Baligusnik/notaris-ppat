# Stage 8 Report - Staging, UAT, and Repository Preparation

## 1. Ringkasan Tahap 8

Status saat ini: `READY WITH CONDITIONS`.

Yang sudah dilakukan secara lokal:

- Baseline checkpoint 7C diverifikasi.
- Branch `checkpoint-tahap-8-staging-uat` dibuat.
- Clean clone dari repository lokal berhasil.
- Composer install, `npm ci`, dan frontend build berhasil di clean clone.
- Migration dari nol berhasil pada database SQLite staging simulation.
- Seeder default berhasil pada clean clone.
- Test suite clean clone lulus.
- Seeder staging representatif tersedia dan lulus automated test.
- Alias restore dry-run tersedia: `php artisan noms:restore-backup-dry-run <backup>`.
- Artefak staging/UAT/repository audit/CI disiapkan.

Yang belum bisa dilakukan tanpa lingkungan/aktor nyata:

- Deployment ke server staging HTTPS.
- Database MySQL/MariaDB `notaris_ppat_staging`.
- Backup staging melalui akun notaris di server.
- Restore ke database kedua `notaris_ppat_restore_test`.
- UAT responden nyata.
- Validasi template kantor dan PPAT.
- Black box staging 60 skenario dengan hasil aktual.
- Performance test volume besar pada server staging.

## 2. Clean Clone

| Pemeriksaan | Status | Catatan |
| ----------- | ------ | ------- |
| `git clone --no-hardlinks` dari repo lokal | PASS | Proteksi Git safe.directory dan permission hardlink Windows perlu workaround |
| `composer install` | PASS | 109 package terpasang dari lockfile |
| `npm ci` | PASS | 63 package, 0 vulnerability |
| `npm run build` | PASS | Vite build berhasil |
| `.env` dari `.env.example` | PASS | Simulasi staging lokal memakai SQLite |
| `php artisan key:generate` | PASS | Key dibuat di clean clone temp |
| `php artisan migrate --force` | PASS | 18 migration dari nol |
| `php artisan db:seed --force` | PASS | Seeder default berjalan |
| `php artisan test` | PASS | 133 test, 736 assertion |

## 3. Staging

| Komponen | Konfigurasi | Status |
| -------- | ----------- | ------ |
| Local staging simulation | SQLite temp | PASS |
| Staging server HTTPS | Belum tersedia | NOT RUN |
| MySQL/MariaDB staging | `notaris_ppat_staging` | NOT RUN |
| Restore database kedua | `notaris_ppat_restore_test` | NOT RUN |
| Seeder staging representatif | `StagingDemoSeeder` | READY, tested |

## 4. Production Readiness

| Lingkungan | PASS | WARNING | BLOCKED |
| ---------- | ---: | ------: | ------: |
| Development local | 16 | 7 | 0 |
| Clean clone staging simulation | 16 | 7 | 0 |
| Server staging HTTPS | - | - | NOT RUN |

Warning local/simulation:

- `APP_ENV` bukan production.
- `APP_URL` masih HTTP/local.
- `SESSION_SECURE_COOKIE` false karena simulasi HTTP lokal.
- Public storage link belum ada.
- Backup path parent perlu dibuat pada clean clone simulation.
- PPAT template belum disetujui.
- Maintenance password hash belum diset.

## 5. Backup dan Restore

Belum dijalankan pada staging server nyata. Aturan:

- Backup staging harus private.
- Dry-run restore wajib dilakukan dulu.
- Restore apply hanya ke database kedua.
- Jangan restore ke database development utama.

## 6. E2E Role

| Role | Skenario | Status |
| ---- | -------- | ------ |
| Client | Register, pengajuan, tracking, upload, appointment, notifikasi, profile | NOT RUN STAGING |
| Staff | Progress, request dokumen, verifikasi, appointment, repertorium open | NOT RUN STAGING |
| Admin | Dashboard, filter, laporan, export, repertorium | NOT RUN STAGING |
| Notaris | Approval staff, audit, lock/unlock, maintenance, backup | NOT RUN STAGING |

## 7. Black Box

Lembar kerja 60 skenario tersedia di `docs/uat/BLACK_BOX_STAGING.md`.

- Total: 60
- Pass: 0
- Fail: 0
- Blocked: 0
- Not run: 60

## 8. UAT

Paket UAT tersedia di `docs/uat`.

- Responden nyata: belum dilakukan.
- Persentase: belum ada.
- Interpretasi: belum ada.
- Issue tracker: `docs/uat/UAT_ISSUES.md`.

## 9. Validasi Template

| Template | Status | Revisi |
| -------- | ------ | ------ |
| Akta Notaris | NOT RUN | Belum divalidasi kantor |
| Legalisasi | NOT RUN | Belum divalidasi kantor |
| Waarmerking | NOT RUN | Belum divalidasi kantor |
| Wasel Protes | NOT RUN | Belum divalidasi kantor |
| PPAT | BLOCKED BY APPROVAL | Belum boleh disetujui di kode |
| NIHIL | NOT RUN | Belum divalidasi kantor |
| Rekap bulanan/tahunan | NOT RUN | Belum divalidasi kantor |

## 10. Performance

| Operasi | Volume | Waktu | Memory | Status |
| ------- | -----: | ----: | -----: | ------ |
| PDF | 500 row | 13 ms lokal | 2 MB lokal | PASS LOCAL |
| XLSX | 1000 row | 64 ms lokal | 0 MB lokal | PASS LOCAL |
| Dashboard/pengajuan/audit besar | Sesuai target staging | - | - | NOT RUN |

## 11. Repository Audit

- `.gitignore` diperketat untuk staging env, database lokal, backup, PDF/XLSX, dan UAT response.
- CI minimal ditambahkan.
- README/installation/docs staging disiapkan.
- `git diff --check`: PASS.
- Forbidden tracked file scan: hanya `storage/app/private/.gitignore` dan `storage/logs/.gitignore`, tidak ada isi private/log.
- Current tracked secret scan: hanya placeholder/null/test password dan daftar field sanitasi, bukan credential nyata.
- History pattern scan: ada match lama pada placeholder/test/seeder; tidak ada `.env` tracked pada scan path sensitif.
- Secret scan harus tetap diulang tepat sebelum push.

## 12. Testing

Baseline awal Tahap 8:

- Test: 133 passed.
- Assertion: 736.
- Route: 127.
- Migration: 18 `Ran`.
- Composer audit: bersih.
- npm audit: 0 vulnerability.
- Build: berhasil.

Verifikasi akhir lokal setelah artefak Tahap 8:

- Test: 134 passed.
- Assertion: 749.
- Route: 127.
- Migration: 18 `Ran`.
- Composer audit: bersih.
- npm audit: 0 vulnerability.
- Build: berhasil.
- Production readiness local: 0 blocked, 7 warning.

## 13. Data Legacy

Data legacy development tidak diubah pada tahap ini:

- `file_applications.service_code = NULL` tetap 25 pada baseline local.
- Repertorium legacy tanpa periode tetap 4 pada baseline local.
- Tidak ada reset database development.

## 14. Known Issues

- Staging server nyata belum tersedia di sesi ini.
- UAT responden nyata belum dilakukan.
- Validasi template kantor belum dilakukan.
- PPAT belum disetujui final.
- Restore apply belum diuji ke database kedua.
- Clean clone pada Windows memerlukan workaround Git ownership/hardlink.

## 15. Keputusan

`READY WITH CONDITIONS`.

Alasan: repository siap dibawa ke staging, tetapi production pilot belum boleh diputuskan sampai staging server, UAT nyata, backup/restore staging, validasi template, dan black box aktual selesai.

## 16. Checkpoint

- Branch: `checkpoint-tahap-8-staging-uat`
- Commit: dibuat setelah verifikasi akhir lokal.
- Push: belum dilakukan.

## 17. Rekomendasi Berikutnya

Selesaikan staging server nyata, UAT, validasi template, backup/restore, lalu lanjut:

```text
Tahap 9 - Push repository GitHub, deployment pilot terbatas, monitoring, dan penyusunan dokumentasi skripsi final
```
