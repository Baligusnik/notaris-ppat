# Rollback Plan NOMS Staging/Production Pilot

Rollback dilakukan jika deployment menyebabkan error kritis, login/authorization gagal, private storage bocor, migration tidak kompatibel, backup gagal diverifikasi, atau alur utama kantor tidak bisa dipakai.

## Prinsip

- Aktifkan maintenance mode sebelum rollback.
- Gunakan backup yang dibuat tepat sebelum deployment.
- Jangan menghapus kolom/data production tanpa review.
- Untuk migration additive, rollback source code biasanya lebih aman daripada rollback database.
- Migration destructive/irreversible harus diperlakukan sebagai insiden dan dianalisis terpisah.

## Source Code

1. Catat commit/branch yang bermasalah.
2. Switch ke commit/tag terakhir yang sehat.
3. Jalankan `composer install --no-dev --optimize-autoloader`.
4. Jalankan `npm ci` dan `npm run build` jika asset berubah.
5. Jalankan cache ulang Laravel.

## Database

1. Gunakan backup pre-deployment yang hash-nya sudah diverifikasi.
2. Uji restore pada database kedua terlebih dahulu.
3. Hitung record penting: users, file_applications, progress, documents, appointments, repertorium, audit.
4. Restore ke database utama hanya setelah verifikasi database kedua berhasil dan disetujui operator.

## File Private

1. Verifikasi backup file private dummy/production sesuai konteks.
2. Jangan restore file private ke public storage.
3. Pastikan ownership dan permission storage benar.

## Verifikasi Setelah Rollback

```bash
php artisan optimize:clear
php artisan migrate:status
php artisan route:list
php artisan noms:health-check
php artisan noms:check-production-readiness
```

Uji manual:

- Login role client/staff/admin/notary.
- Tracking publik.
- Detail pengajuan.
- Dokumen private preview/download.
- Appointment.
- Repertorium.
- Audit trail.

## Insiden

Catat:

- Waktu mulai dan selesai.
- Commit bermasalah.
- Backup yang dipakai.
- Dampak pengguna.
- Data yang direstore.
- Hasil verifikasi.
- Tindakan pencegahan berikutnya.
