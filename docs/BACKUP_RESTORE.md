# Backup and Restore

## Backup

Backup dibuat dari Maintenance Center dan disimpan di private storage. Metadata yang dicatat mencakup UUID, tipe, file name, disk, ukuran, hash SHA-256, status, actor, dan waktu.

## Verifikasi

Gunakan verify backup dari Maintenance Center atau service integrity. Hash harus cocok sebelum file dianggap valid.

## Restore Dry-Run

Command aman:

```bash
php artisan noms:restore-backup {backup-id-atau-uuid} --dry-run
```

Dry-run:

- Membaca metadata backup.
- Memastikan file ada di private storage.
- Memvalidasi SHA-256.
- Mengecek format dasar SQL/ZIP/JSON.
- Menampilkan dampak.
- Tidak mengubah database.
- Tidak mengekstrak file ke lokasi aktif.

Restore apply sengaja tidak tersedia pada command ini. Restore nyata wajib dilakukan di database sementara/staging terlebih dahulu.

## Retensi

Retensi default mengikuti `BACKUP_RETENTION_DAYS`. Backup tidak boleh masuk Git atau dikirim lewat channel tidak aman.
