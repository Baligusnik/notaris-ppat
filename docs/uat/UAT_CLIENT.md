# UAT Client

## Skenario

1. Register/login sebagai klien testing.
2. Buka dashboard user.
3. Buat pengajuan baru dengan layanan berbeda.
4. Isi para pihak sederhana, data objek/transaksi, dan dokumen testing.
5. Submit pengajuan dan catat kode tracking.
6. Buka detail pengajuan milik sendiri.
7. Cek progress, permintaan dokumen tambahan, dokumen, dan jadwal.
8. Logout lalu cek tracking publik memakai kode tracking.
9. Coba akses detail pengajuan milik user lain dan pastikan ditolak.
10. Pastikan dokumen pribadi tidak bisa diakses publik.

## Kriteria Lulus

- Pengajuan baru tersimpan ke database.
- Kode tracking unik muncul setelah submit.
- Dashboard dan detail hanya menampilkan data milik klien tersebut.
- Tracking publik menampilkan tahapan tanpa dokumen pribadi.
- Upload dokumen testing tersimpan di private storage.
