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
7. Renderer PDF/XLSX internal memiliki batas pengujian yang harus dilaporkan setelah stress test manual.
8. File dashboard client lama masih non-UTF8 dan belum dikonversi.
9. CSP masih mengizinkan inline script/style karena dashboard legacy.
10. `composer audit` menemukan advisory medium pada `guzzlehttp/guzzle` dan `guzzlehttp/psr7`; update dependency perlu patch terkontrol.
11. `npm audit` belum bisa dijalankan karena tidak ada lockfile npm.
12. `npm run build` belum berhasil di mesin ini karena executable `vite` tidak tersedia.

## Keputusan

`READY WITH CONDITIONS`.

Alasan: flow utama dan hardening inti sudah tersedia, tetapi RC final masih bergantung pada UAT nyata, review `.env` production, stress test renderer volume besar, dan penyelesaian known issues yang memang tidak diblokir pada tahap ini.
