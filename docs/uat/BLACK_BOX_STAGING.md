# Black Box Staging

Status: belum dijalankan pada staging server nyata. Tabel ini adalah lembar kerja untuk hasil aktual.

| ID | Modul | Skenario | Expected | Actual | Status | Catatan |
| -- | ----- | -------- | -------- | ------ | ------ | ------- |
| BB-001 | Auth | Login benar | Masuk dashboard sesuai role | - | NOT RUN | - |
| BB-002 | Auth | Login salah | Ditolak tanpa bocor detail | - | NOT RUN | - |
| BB-003 | Auth | Rate limit login | Request dibatasi | - | NOT RUN | - |
| BB-004 | Auth | Logout | Session invalid | - | NOT RUN | - |
| BB-005 | Auth | Forgot password | Pesan aman | - | NOT RUN | - |
| BB-006 | Auth | Reset password | Password berubah | - | NOT RUN | - |
| BB-007 | Auth | Akun inactive | Ditolak | - | NOT RUN | - |
| BB-008 | Auth | Staff pending | Ditolak menunggu approval | - | NOT RUN | - |
| BB-009 | Auth | Staff blocked | Ditolak | - | NOT RUN | - |
| BB-010 | Pengajuan | Form valid | Pengajuan tersimpan | - | NOT RUN | - |
| BB-011 | Pengajuan | Field wajib kosong | Validasi muncul | - | NOT RUN | - |
| BB-012 | Pengajuan | Layanan tidak aktif | Ditolak | - | NOT RUN | - |
| BB-013 | Pengajuan | Double submit | Tidak merusak nomor unik | - | NOT RUN | - |
| BB-014 | Pengajuan | Ownership detail | User lain ditolak | - | NOT RUN | - |
| BB-015 | Pengajuan | Internal note | Tidak tampil ke client | - | NOT RUN | - |
| BB-016 | Tracking | Kode benar | Ringkasan dan tahapan tampil | - | NOT RUN | - |
| BB-017 | Tracking | Kode salah | Pesan tidak ditemukan | - | NOT RUN | - |
| BB-018 | Tracking | Rate limit | Request dibatasi | - | NOT RUN | - |
| BB-019 | Tracking | Dokumen pribadi | Tidak tampil | - | NOT RUN | - |
| BB-020 | Dokumen | Upload valid | File private tersimpan | - | NOT RUN | - |
| BB-021 | Dokumen | File invalid | Ditolak | - | NOT RUN | - |
| BB-022 | Dokumen | File besar | Ditolak | - | NOT RUN | - |
| BB-023 | Dokumen | Client lain | Preview/download ditolak | - | NOT RUN | - |
| BB-024 | Dokumen | Preview authorized | File tampil via controller | - | NOT RUN | - |
| BB-025 | Dokumen | Download authorized | File terunduh | - | NOT RUN | - |
| BB-026 | Dokumen | Approve | Status approved | - | NOT RUN | - |
| BB-027 | Dokumen | Reject dengan note | Status rejected + alasan | - | NOT RUN | - |
| BB-028 | Document request | Staff meminta dokumen | Request pending tersimpan | - | NOT RUN | - |
| BB-029 | Document request | Client upload tambahan | Status uploaded | - | NOT RUN | - |
| BB-030 | Appointment | Client buat jadwal | Pending/approved | - | NOT RUN | - |
| BB-031 | Appointment | Staff approve | Status approved | - | NOT RUN | - |
| BB-032 | Appointment | Notaris alternatif | Opsi terlihat client | - | NOT RUN | - |
| BB-033 | Appointment | Client accept alternatif | Approved | - | NOT RUN | - |
| BB-034 | Appointment | Client decline alternatif | Cancelled/rejected | - | NOT RUN | - |
| BB-035 | Appointment | Cancel jadwal | Cancelled | - | NOT RUN | - |
| BB-036 | Appointment | Complete jadwal | Completed | - | NOT RUN | - |
| BB-037 | Appointment | Tanggal lampau | Ditolak validasi | - | NOT RUN | - |
| BB-038 | Repertorium | Buka periode | Open | - | NOT RUN | - |
| BB-039 | Repertorium | Tambah entry | Entry tersimpan | - | NOT RUN | - |
| BB-040 | Repertorium | Nomor duplikat | Ditolak | - | NOT RUN | - |
| BB-041 | Repertorium | Lock periode | Locked | - | NOT RUN | - |
| BB-042 | Repertorium | Unlock periode | Open kembali | - | NOT RUN | - |
| BB-043 | Repertorium | Periode NIHIL | Format NIHIL | - | NOT RUN | - |
| BB-044 | Repertorium | Export PDF | File private | - | NOT RUN | - |
| BB-045 | Repertorium | Export XLSX | File private | - | NOT RUN | - |
| BB-046 | Repertorium | PPAT final blocked | Ditolak jika belum approved | - | NOT RUN | - |
| BB-047 | Notifikasi | Dibuat event | Notification ada | - | NOT RUN | - |
| BB-048 | Notifikasi | Mark read | read_at terisi | - | NOT RUN | - |
| BB-049 | Notifikasi | Read all | Semua read | - | NOT RUN | - |
| BB-050 | Notifikasi | Ownership | User lain ditolak | - | NOT RUN | - |
| BB-051 | Audit | Notaris akses audit | Tampil | - | NOT RUN | - |
| BB-052 | Audit | Staff/client akses audit | Ditolak | - | NOT RUN | - |
| BB-053 | Audit | Sanitasi metadata | Secret tidak tampil | - | NOT RUN | - |
| BB-054 | Maintenance | Challenge | Reauth diminta | - | NOT RUN | - |
| BB-055 | Maintenance | Password salah berulang | Rate limit/ditolak | - | NOT RUN | - |
| BB-056 | Maintenance | Backup | Backup private + audit | - | NOT RUN | - |
| BB-057 | Maintenance | Restore dry-run | Tidak mengubah DB | - | NOT RUN | - |
| BB-058 | Maintenance | Unauthorized | 403 | - | NOT RUN | - |
| BB-059 | Session | List perangkat | IP masked | - | NOT RUN | - |
| BB-060 | Session | Revoke perangkat | Session terhapus | - | NOT RUN | - |
