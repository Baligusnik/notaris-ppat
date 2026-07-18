# Security

## Authorization

- Client hanya boleh membuka pengajuan dan dokumen miliknya.
- Staff/admin/notary hanya boleh mengakses area sesuai middleware role.
- Maintenance Center hanya untuk notary dengan permission maintenance dan re-authentication.

## Private Documents

Dokumen sensitif disimpan di private disk. Preview/download selalu melalui controller `DocumentController`, bukan direct public URL. File path tidak ditampilkan ke client.

## Session and Device

Session memakai driver database. Halaman perangkat aktif menampilkan browser/platform, IP termasking, waktu aktif, status current device, dan tombol revoke. Session ID asli, cookie, token, dan payload tidak ditampilkan.

## Security Headers

Middleware `SecurityHeaders` menambahkan:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy`
- CSP dasar yang masih mengizinkan inline script/style legacy
- HSTS hanya saat production dan HTTPS

## Rate Limit

Rate limit aktif untuk login/reset, contact, tracking publik, document download/preview, export laporan, export repertorium, dan maintenance actions.

## Production

Gunakan `APP_DEBUG=false`, HTTPS, secure cookie, log level warning, private storage, backup protected, dan queue/scheduler yang terpantau.

## Known Risks

- Dashboard client lama masih non-UTF8 dan belum dikonversi.
- CSP masih memakai `unsafe-inline` karena banyak Blade/JS legacy inline.
- Social login, payment, dan chat belum aktif.
