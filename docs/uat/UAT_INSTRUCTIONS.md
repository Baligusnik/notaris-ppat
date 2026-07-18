# Instruksi UAT NOMS v1.0.0-rc.1

Tujuan UAT adalah memastikan flow utama NOMS dipahami dan bisa dipakai oleh klien, staff/admin, dan notaris sebelum kandidat release dipakai pada lingkungan staging/production.

## Aturan Pelaksanaan

- Gunakan data testing/staging, bukan data dokumen asli.
- Jangan menulis password, NIK asli, nomor sertifikat asli, atau dokumen rahasia di form hasil UAT.
- Setiap tester menjalankan skenario sesuai rolenya.
- Nilai setiap skenario dengan angka 1 sampai 5:
  - 1 = gagal digunakan
  - 2 = banyak hambatan
  - 3 = bisa dipakai dengan catatan penting
  - 4 = baik dengan catatan kecil
  - 5 = siap digunakan
- Isi file `docs/uat/UAT_RESULT_TEMPLATE.csv`.
- Hitung hasil dengan:

```bash
php artisan noms:calculate-uat-results docs/uat/UAT_RESULT_TEMPLATE.csv
```

## Ambang Keputusan

- `>= 90%`: layak lanjut production setelah blocker checklist ditutup.
- `80% - 89.99%`: layak RC dengan catatan perbaikan minor.
- `< 80%`: belum layak release candidate final.

## Catatan Release

RC ini masih memiliki kondisi manual:

- Template PPAT harus disetujui manual sebelum production.
- Konfigurasi `.env` production wajib direview manual.
- Backup production/staging wajib dibuat sebelum migrasi data nyata.
- Social login, pembayaran, chat, dan API Flutter belum masuk scope RC.
