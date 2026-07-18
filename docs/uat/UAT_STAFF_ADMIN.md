# UAT Staff/Admin

## Skenario

1. Login sebagai staff/admin yang aktif.
2. Buka dashboard admin/staff.
3. Pastikan ringkasan pengajuan, jadwal, dokumen, dan transaksi tampil.
4. Buka detail pengajuan dari tabel.
5. Cek ringkasan berkas, para pihak, data transaksi, dokumen, progress, dan jadwal.
6. Update progress pengajuan dari halaman detail.
7. Buat permintaan dokumen tambahan.
8. Verifikasi dokumen pengajuan jika ada.
9. Buat jadwal manual dan batalkan jadwal testing.
10. Cek repertorium dan export sesuai role yang diizinkan.

## Kriteria Lulus

- Tidak ada error 500/403 yang tidak sesuai role.
- Data yang tampil berasal dari database testing.
- Update progress tersimpan dan muncul di detail/tracking.
- Permintaan dokumen tersimpan.
- Jadwal manual/cancel tersimpan.
- Tidak ada dokumen private tampil melalui URL public bebas.
