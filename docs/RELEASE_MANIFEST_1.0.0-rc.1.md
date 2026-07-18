# Release Manifest - NOMS v1.0.0-rc.1

| Item | Nilai |
| ---- | ----- |
| Versi | 1.0.0-rc.1 |
| Branch release | release/noms-v1.0.0-rc.1 |
| Commit baseline paket | 324b8f8 |
| Tanggal | 2026-07-18 |
| PHP | 8.4.11 |
| Laravel | 13.15.0 |
| Node | 22.18.0 |
| npm | 10.9.3 |
| Database local | MySQL/MariaDB development |
| Migration count | 18 Ran |
| Route count | 127 |
| Test count final local | 138 |
| Assertion count final local | 761 |
| Composer audit | Bersih |
| Composer platform requirements | Lulus |
| npm audit | 0 vulnerability |
| Frontend build | Berhasil |
| Clean clone | Berhasil pada Tahap 8; simulasi final dijalankan ulang setelah commit Tahap 9A |
| CI | GitHub Actions minimal tersedia |
| Health check CLI | `php artisan noms:health-check` |
| Pre-push check CLI | `php artisan noms:pre-push-check` |
| Staging HTTPS nyata | Belum dilakukan |
| UAT nyata | Belum dilakukan |
| Backup/restore staging | Belum dilakukan pada server staging |
| PPAT template | Belum disetujui final |
| Legacy `service_code = NULL` | Baseline 25 sebelum test isolation incident; local DB saat ini perlu dipulihkan/reseed |
| Legacy repertorium tanpa periode | Baseline 4 sebelum test isolation incident; local DB saat ini perlu dipulihkan/reseed |
| Social login | Placeholder/disabled |
| Payment | Not implemented |
| Chat | Not implemented |
| Keputusan | SAFE TO PUSH WITH CONDITIONS untuk repository; local dev database perlu pemulihan data dummy |

Catatan: commit final Tahap 9A dicatat pada laporan akhir setelah checkpoint lokal dibuat. Manifest ini tidak menyatakan staging server nyata sudah selesai.
