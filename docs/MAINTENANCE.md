# Maintenance Center

Maintenance Center berada di `/noms/system-center`.

## Akses

- Wajib login.
- Wajib role `notary`.
- Wajib permission `maintenance.access`.
- Wajib re-authentication password maintenance.
- Rate limit aktif pada aksi berisiko.

URL tersembunyi bukan satu-satunya keamanan. Role, permission, session maintenance, CSRF, dan audit tetap wajib.

## Modul

- Backup database/uploads/full.
- Verifikasi/download/delete backup.
- Storage scan dan cleanup preview.
- Cache clear/optimize.
- Queue restart/status.
- Scheduler status/run.
- Security summary.
- Emergency mode.

## Larangan

Jangan menerima raw command dari request. Jangan melakukan restore apply pada database utama tanpa prosedur staging dan approval tertulis.
