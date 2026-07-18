# Performance Staging Checklist

Gunakan data dummy. Jangan melakukan load test destruktif pada server kantor.

| Operasi | Volume Target | Waktu | Memory | Status | Catatan |
| ------- | ------------: | ----: | -----: | ------ | ------- |
| Daftar pengajuan | 500 | - | - | NOT RUN | Staging server dibutuhkan |
| Progress | 2000 | - | - | NOT RUN | Staging server dibutuhkan |
| Document request | 500 | - | - | NOT RUN | Staging server dibutuhkan |
| Notifications | 2000 | - | - | NOT RUN | Staging server dibutuhkan |
| Audit events | 5000 | - | - | NOT RUN | Staging server dibutuhkan |
| Repertorium entries | 1000 | - | - | NOT RUN | Staging server dibutuhkan |
| PDF | 500 row | 13 ms lokal | 2 MB lokal | PASS LOCAL | `php artisan noms:stress-renderers` |
| XLSX | 1000 row | 64 ms lokal | 0 MB lokal | PASS LOCAL | `php artisan noms:stress-renderers` |
| XLSX | 5000 row | - | - | NOT RUN | Uji staging sebelum menaikkan limit |

Batas RC awal:

- PDF: 500 row.
- XLSX: 1000 row.

Jika ingin menaikkan limit XLSX sampai 5000 row, jalankan stress test di staging server dan catat ukuran file, durasi, dan memory.
