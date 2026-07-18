# Release Notes - NOMS v1.0.0-rc.1

## Status Modul Final

| Modul | Frontend | Backend | Database | Authorization | Audit | Test | Status |
| ----- | -------- | ------- | -------- | ------------- | ----- | ---- | ------ |
| Public home | Ada | Ada | Tidak perlu | Guest | N/A | Partial | READY |
| Tracking publik | Ada | Ada | file_applications/progress | Guest + rate limit | N/A | Partial | READY WITH LIMITATION |
| Login | Ada | Ada | users/sessions | Guest/auth | Ada | Ada | READY |
| Register | Ada | Ada | users | Guest | Partial | Ada | READY WITH LIMITATION |
| Lupa/reset password | Ada | Ada | password_reset_tokens/sessions | Guest | Ada | Ada | READY |
| Dashboard Client | Ada | Ada | Multi-table | Client | Partial | Partial | READY WITH LIMITATION |
| Detail pengajuan Client | Ada | Ada | Multi-table | Ownership | Partial | Ada | READY |
| Pengajuan baru | Ada | Ada | file_applications/parties/documents/progress | Client | Ada | Ada | READY |
| Progress | Ada | Ada | file_progress_steps | Staff/admin | Ada | Ada | READY |
| Document request | Ada | Ada | document_requests/application_documents | Staff/admin/client | Ada | Ada | READY |
| Private document | Ada | Ada | application_documents | Ownership/role | Ada | Ada | READY |
| Appointment | Ada | Ada | appointments | Role/ownership | Ada | Ada | READY |
| Notification | Ada | Ada | notifications | Ownership | Ada | Ada | READY |
| Profile | Ada | Ada | users/sessions | Auth | Ada | Ada | READY |
| Dashboard Staff | Ada | Ada | Multi-table | staff approved | Ada | Partial | READY WITH LIMITATION |
| Dashboard Admin | Ada | Ada | Multi-table | admin | Ada | Partial | READY WITH LIMITATION |
| Dashboard Notaris | Ada | Ada | Multi-table | notary | Ada | Partial | READY WITH LIMITATION |
| Approval Staff | Ada | Ada | users | notary | Ada | Ada | READY |
| Audit Trail | Ada | Ada | audit_events | notary | N/A | Partial | READY |
| Repertorium | Ada | Ada | deed_numberings/periods | role | Ada | Ada | READY WITH LIMITATION |
| Export PDF/Excel | Ada | Ada | private exports | role + rate limit | Ada | Ada | READY WITH LIMITATION |
| Laporan operasional | Ada | Ada | operational_report_exports | admin/notary | Ada | Ada | READY |
| Maintenance Center | Ada | Ada | system_backups/audit | notary + reauth | Ada | Ada | READY WITH LIMITATION |
| Backup | Ada | Ada | system_backups | maintenance permission | Ada | Ada | READY WITH LIMITATION |
| Restore | CLI dry-run | Dry-run only | system_backups | CLI/operator | Reported | Ada | PARTIAL |
| Session/device management | Ada | Ada | sessions | Ownership | Ada | Ada | READY |
| Social login placeholder | Ada | Placeholder | N/A | N/A | N/A | N/A | DISABLED |
| Pembayaran placeholder | Tidak ada | Tidak ada | Tidak ada | N/A | N/A | N/A | NOT IMPLEMENTED |
| Chat placeholder | Tidak ada | Tidak ada | Tidak ada | N/A | N/A | N/A | NOT IMPLEMENTED |

## Fitur Selesai

- Detail pengajuan client mandiri dengan ownership check.
- Session/device management backend berbasis tabel `sessions`.
- Security headers dasar.
- Rate limit tracking, document preview/download, export laporan, dan export repertorium.
- Restore dry-run CLI.
- Error page aman.
- Dokumentasi instalasi, konfigurasi, role guide, security, backup/restore, testing, UAT, dan release checklist.

## Known Issues

1. Template PPAT belum divalidasi final.
2. Empat data Repertorium legacy belum dimigrasikan.
3. Dua puluh lima pengajuan legacy belum memiliki `service_code`.
4. Social login belum aktif.
5. Pembayaran belum tersedia.
6. Chat real-time belum tersedia.
7. Renderer PDF/XLSX internal sudah memiliki stress command dan batas RC awal: PDF 500 row, XLSX 1000 row.
8. File dashboard client lama masih non-UTF8 dan belum dikonversi.
9. CSP masih mengizinkan inline script/style karena dashboard legacy.
10. UAT nyata belum diisi oleh pengguna kantor.
11. `npm ci` di workspace Windows dapat gagal jika file native Tailwind masih terkunci oleh proses sebelumnya; clean temp install sudah diverifikasi.

## Keputusan

`READY WITH CONDITIONS`.

Alasan: flow utama dan hardening inti sudah tersedia, tetapi RC final masih bergantung pada UAT nyata, review `.env` production, stress test renderer volume besar, dan penyelesaian known issues yang memang tidak diblokir pada tahap ini.

## Tahap 7C

- Dependency advisory Guzzle/PSR-7 ditutup dengan targeted update:
  - `guzzlehttp/guzzle` menjadi `7.15.0`
  - `guzzlehttp/psr7` menjadi `2.13.0`
- Frontend lockfile ditambahkan melalui `package-lock.json`.
- Script Vite disesuaikan agar stabil pada path Windows yang mengandung karakter `&`.
- Build frontend tidak lagi bergantung fetch font remote pada waktu compile.
- Command readiness produksi ditambahkan: `php artisan noms:check-production-readiness`.
- Command stress renderer ditambahkan: `php artisan noms:stress-renderers`.
- Command kalkulasi UAT ditambahkan: `php artisan noms:calculate-uat-results docs/uat/UAT_RESULT_TEMPLATE.csv`.
- Paket UAT role client, staff/admin, dan notaris tersedia di `docs/uat`.
- Data legacy tetap dipertahankan:
  - 25 `file_applications.service_code = NULL`
  - 4 repertorium legacy tanpa periode

Keputusan RC tetap `READY WITH CONDITIONS`: aman untuk kandidat release internal/staging, belum untuk production penuh sampai konfigurasi production, UAT nyata, backup, dan persetujuan template PPAT selesai.
