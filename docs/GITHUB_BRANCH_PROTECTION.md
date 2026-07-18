# GitHub Branch Protection Recommendation

Jangan ubah pengaturan GitHub sebelum repository diperiksa dan pemilik memberi persetujuan.

Rekomendasi untuk branch utama:

- Pull request wajib sebelum merge.
- CI GitHub Actions wajib lulus.
- Minimal satu review.
- Force push ditolak.
- Delete branch protection aktif.
- Require branch up to date sebelum merge jika workflow tim membutuhkan.
- Secret scanning/Dependabot dapat diaktifkan jika tersedia.
- Jangan menyimpan secret production sebagai repository variable biasa.
- Gunakan environment secret GitHub hanya untuk staging/production jika deployment otomatis nanti disetujui.

Tahap 9A tidak mengaktifkan deployment otomatis.
