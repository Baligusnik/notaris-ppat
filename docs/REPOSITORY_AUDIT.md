# Repository Audit Checklist

Status awal Tahap 8: repository belum dipush. Audit ini harus diulang tepat sebelum push.

## Hasil Lokal Tahap 8

- `git diff --check`: PASS.
- Scan file sensitif tracked: hanya `storage/app/private/.gitignore` dan `storage/logs/.gitignore`.
- `.env`, `.env.staging`, `node_modules`, `vendor`, `public/build`, backup, PDF/XLSX export, dan dokumen private tidak tracked.
- Secret scan tracked files: hanya placeholder/null/test value dan daftar field sensitif untuk sanitasi.
- History pattern scan menemukan commit lama yang mengandung pola test/placeholder; tidak ada indikasi `.env` tracked dari path scan sensitif.

## Perintah

```bash
git status --short
git diff --check
git ls-files
git log --stat
```

## Tidak Boleh Tracked

- `.env`
- `.env.staging`
- backup SQL/dump/zip
- dokumen private
- PDF/XLSX export
- CSV UAT berisi responden nyata
- `storage/logs`
- `storage/app/private`
- `node_modules`
- `vendor`
- database lokal SQLite/MySQL dump
- cache Laravel
- credential, token, API key, private key

## Secret Scan

Pola yang dicek:

```text
APP_KEY
DB_PASSWORD
MAIL_PASSWORD
API_KEY
SECRET
TOKEN
PRIVATE KEY
password123
admin123
```

Jika ditemukan secret nyata:

1. Jangan push.
2. Hapus dari source.
3. Rotasi credential.
4. Evaluasi rewrite history.
5. Laporkan lokasi tanpa menampilkan nilai secret.
