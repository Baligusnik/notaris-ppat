# Testing

## Automated Regression

Perintah standar:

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
php artisan noms:stress-renderers
```

## End-to-End Matrix

| Role | Skenario | Status |
| ---- | -------- | ------ |
| Client | Register/login, buat pengajuan, detail mandiri, tracking, upload dokumen, appointment, notifikasi | Covered by automated partial + manual required |
| Staff | Login approved, detail pengajuan, update progress, request/verifikasi dokumen, appointment, repertorium open/locked | Covered by automated partial + manual required |
| Admin | Dashboard, filter, progress, dokumen, appointment, repertorium, export, laporan operasional | Covered by automated partial + manual required |
| Notaris | Approval staff, audit, appointment, repertorium lock/unlock, maintenance, backup, restore dry-run, session revoke | Covered by automated partial + manual required |

## Black Box Scenarios

| ID | Modul | Skenario | Input | Langkah | Hasil Diharapkan | Hasil Aktual | Status |
| -- | ----- | -------- | ----- | ------- | ---------------- | ------------ | ------ |
| BB-001 | Auth | Login benar | Email/password valid | Submit login | Masuk dashboard sesuai role | Pending manual | Pending |
| BB-002 | Auth | Login salah | Password salah | Submit login | Ditolak tanpa bocor detail | Pending manual | Pending |
| BB-003 | Auth | Rate limit login | Banyak percobaan | Submit berulang | Dibatasi | Pending manual | Pending |
| BB-004 | Auth | Logout | Sesi aktif | Klik logout | Session invalid | Pending manual | Pending |
| BB-005 | Auth | Forgot password | Email valid | Submit form | Pesan aman | Pending manual | Pending |
| BB-006 | Auth | Reset password | Token valid | Submit password | Password berubah, session lama dicabut | Pending manual | Pending |
| BB-007 | Auth | Akun inactive | User inactive | Login | Ditolak | Pending manual | Pending |
| BB-008 | Auth | Staff pending | Staff pending | Login | Ditolak menunggu approval | Pending manual | Pending |
| BB-009 | Auth | Staff blocked | Staff blocked | Akses dashboard | 403/session invalid | Pending manual | Pending |
| BB-010 | Pengajuan | Form valid | Data lengkap | Submit | Pengajuan tersimpan | Pending manual | Pending |
| BB-011 | Pengajuan | Field wajib kosong | Layanan kosong | Submit | Validasi muncul | Pending manual | Pending |
| BB-012 | Pengajuan | Layanan tidak aktif | Service inactive | Submit | Ditolak | Pending manual | Pending |
| BB-013 | Pengajuan | Double submit | Submit cepat | Submit dua kali | Tidak merusak nomor unik | Pending manual | Pending |
| BB-014 | Pengajuan | Ownership detail | ID user lain | Buka URL | 403/404 | Passed automated | Passed |
| BB-015 | Pengajuan | Internal note | Internal note ada | Buka client detail | Tidak tampil | Passed automated | Passed |
| BB-016 | Tracking | Kode benar | Tracking valid | Cari | Data ringkas tampil | Pending manual | Pending |
| BB-017 | Tracking | Kode salah | Random | Cari | Pesan tidak ditemukan | Pending manual | Pending |
| BB-018 | Tracking | Rate limit | Banyak request | Submit berulang | 429 | Passed automated | Passed |
| BB-019 | Tracking | Catatan internal | Internal note ada | Cek tracking | Tidak tampil | Pending manual | Pending |
| BB-020 | Dokumen | Upload valid | PDF/JPG/PNG | Submit | File private | Covered automated | Partial |
| BB-021 | Dokumen | File invalid | EXE | Upload | Ditolak | Covered existing | Partial |
| BB-022 | Dokumen | File besar | > batas | Upload | Ditolak | Covered existing | Partial |
| BB-023 | Dokumen | Client lain | Dokumen user lain | Preview | 403 | Covered existing | Partial |
| BB-024 | Dokumen | Preview | File private | Klik preview | File tampil via controller | Covered existing | Partial |
| BB-025 | Dokumen | Download | File private | Klik download | Download authorized | Covered existing | Partial |
| BB-026 | Dokumen | Approve | Dokumen pending | Staff approve | Status approved | Covered existing | Partial |
| BB-027 | Dokumen | Reject | Note wajib | Staff reject | Status rejected + alasan | Covered existing | Partial |
| BB-028 | Appointment | Buat | Data valid | Client submit | Pending/approved sesuai flow | Covered partial | Partial |
| BB-029 | Appointment | Approve | Pending | Staff approve | Approved | Covered partial | Partial |
| BB-030 | Appointment | Alternative | Pending | Notaris alternative | Client melihat opsi | Covered partial | Partial |
| BB-031 | Appointment | Accept | Alternative | Client accept | Approved | Covered automated | Passed |
| BB-032 | Appointment | Decline | Alternative | Client decline | Cancelled/rejected | Pending manual | Pending |
| BB-033 | Appointment | Cancel | Approved/pending | Cancel | Cancelled | Covered partial | Partial |
| BB-034 | Appointment | Complete | Approved | Complete | Completed | Covered automated | Passed |
| BB-035 | Appointment | Konflik slot | Slot sama | Submit | Ditolak unik | Pending manual | Pending |
| BB-036 | Appointment | Tanggal lampau | Past date | Submit | Ditolak validasi | Pending manual | Pending |
| BB-037 | Repertorium | Buka periode | Bulan baru | Create period | Open | Covered existing | Partial |
| BB-038 | Repertorium | Tambah entry | Data valid | Submit | Entry tersimpan | Covered existing | Partial |
| BB-039 | Repertorium | Nomor duplikat | Nomor sama | Submit | Ditolak | Covered existing | Partial |
| BB-040 | Repertorium | Lock | Period open | Lock | Locked | Covered existing | Partial |
| BB-041 | Repertorium | Unlock | Period locked | Unlock | Open kembali | Covered existing | Partial |
| BB-042 | Repertorium | NIHIL | 0 entry | Export | Format NIHIL | Covered existing | Partial |
| BB-043 | Repertorium | Export PDF | Entry valid | Export | File private | Covered existing | Partial |
| BB-044 | Repertorium | Export XLSX | Entry valid | Export | File private | Covered existing | Partial |
| BB-045 | Repertorium | PPAT final blocked | Template not approved | Final export | Ditolak | Known limitation | Partial |
| BB-046 | Notification | Dibuat | Event progress | Update | Notifikasi ada | Covered partial | Partial |
| BB-047 | Notification | Dibaca | Owner | Mark read | read_at terisi | Covered existing | Partial |
| BB-048 | Notification | Read all | Owner | Klik read all | Semua read | Covered existing | Partial |
| BB-049 | Notification | Ownership | User lain | Mark read | 404/403 | Covered existing | Partial |
| BB-050 | Audit | Akses notaris | Notary | Buka audit | Tampil | Pending manual | Pending |
| BB-051 | Audit | Role lain ditolak | Staff/client | Buka audit | 403 | Pending manual | Pending |
| BB-052 | Audit | Sanitasi | Data sensitif | Lihat log | Secret tidak tampil | Pending manual | Pending |
| BB-053 | Maintenance | Challenge | Notary | Buka | Minta reauth | Covered existing | Partial |
| BB-054 | Maintenance | Rate limit | Password salah | Submit berulang | 429/blocked | Pending manual | Pending |
| BB-055 | Maintenance | Backup | Confirm | Submit | Backup private + audit | Covered existing | Partial |
| BB-056 | Maintenance | Restore dry-run | Backup valid | Command dry-run | Tidak mengubah DB | Passed automated | Passed |
| BB-057 | Maintenance | Unauthorized | Client/staff | Buka | 403 | Covered existing | Partial |
| BB-058 | Session | List perangkat | User login | Buka profile/sessions | IP masked | Passed automated | Passed |
| BB-059 | Session | Revoke perangkat | Session sendiri | Revoke | Terhapus | Passed automated | Passed |
| BB-060 | Session | Revoke user lain | Token user lain | Revoke | 404/403 | Passed automated | Passed |

## UAT

Skala Likert: 1 Sangat Tidak Setuju, 2 Tidak Setuju, 3 Netral, 4 Setuju, 5 Sangat Setuju.

Rumus: `Skor diperoleh / Skor maksimum x 100%`.

Kategori: 81-100 Sangat Baik, 61-80 Baik, 41-60 Cukup, 21-40 Kurang, 0-20 Sangat Kurang.

Pertanyaan staff/admin: login mudah, dashboard informatif, pencarian pengajuan, detail jelas, update progress mudah, catatan publik/internal jelas, request dokumen mudah, verifikasi dokumen mudah, appointment mudah, notifikasi membantu, repertorium mudah, laporan jelas, performa baik, hak akses sesuai, efisiensi meningkat.

Pertanyaan notaris: dashboard pengawasan jelas, approval staff mudah, audit mudah dipahami, repertorium membantu, lock/unlock periode jelas, laporan membantu keputusan, maintenance aman, backup jelas, session management jelas, notifikasi penting terlihat, monitoring staff membantu, data pengajuan cukup, hak akses sesuai, keamanan meyakinkan, sistem siap operasional.

Pertanyaan client: pengajuan mudah, tracking jelas, status mudah dipahami, dokumen tambahan jelas, upload mudah, alasan penolakan jelas, appointment mudah, notifikasi membantu, data pribadi terasa aman, sistem memudahkan komunikasi.

Paket UAT RC ada di `docs/uat`:

- `UAT_INSTRUCTIONS.md`
- `UAT_STAFF_ADMIN.md`
- `UAT_NOTARY.md`
- `UAT_CLIENT.md`
- `UAT_RESULT_TEMPLATE.csv`

Hitung hasil UAT CSV:

```bash
php artisan noms:calculate-uat-results docs/uat/UAT_RESULT_TEMPLATE.csv
```

## Performance and Renderer Stress

Catat response time, query count, memory, ukuran file, dan status untuk dashboard utama, tracking, detail pengajuan, repertorium, export PDF/XLSX, dan laporan operasional. Jangan mengarang hasil; isi setelah pengukuran nyata.

Stress renderer RC dapat dijalankan tanpa data production:

```bash
php artisan noms:stress-renderers
```

Batas awal RC:

- PDF repertorium: maksimal 500 row per export.
- XLSX repertorium: maksimal 1000 row per export.

Volume di atas batas tersebut perlu diuji manual di server staging dengan data representatif sebelum dinaikkan.

Hasil pengukuran lokal RC 7C:

| Format | Row | Status | Ukuran | Durasi |
| ------ | --- | ------ | ------ | ------ |
| PDF | 0 | PASS | 1.507 bytes | 0 ms |
| PDF | 1 | PASS | 1.864 bytes | 0 ms |
| PDF | 100 | PASS | 23.761 bytes | 3 ms |
| PDF | 500 | PASS | 114.426 bytes | 20 ms |
| XLSX | 0 | PASS | 3.978 bytes | 7 ms |
| XLSX | 1 | PASS | 4.137 bytes | 7 ms |
| XLSX | 100 | PASS | 8.512 bytes | 12 ms |
| XLSX | 1000 | PASS | 46.062 bytes | 70 ms |
