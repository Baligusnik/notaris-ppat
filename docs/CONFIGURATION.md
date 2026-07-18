# Configuration

Nilai produksi direkomendasikan tanpa menampilkan secret:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-resmi
LOG_LEVEL=warning
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=redis
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=smtp
DB_CONNECTION=mysql
NOMS_VERSION=1.0.0-rc.1
```

## Secret

Jangan commit `.env`, password database, token, backup, file private, log, atau export dokumen.

## HTTPS dan Proxy

Aktifkan HTTPS di reverse proxy/web server. Jika memakai proxy, pastikan konfigurasi trusted proxy Laravel sesuai infrastruktur agar cookie secure, URL generation, dan HSTS bekerja benar.

## Queue dan Scheduler

Production perlu menjalankan worker queue dan scheduler Laravel sesuai kebutuhan notifikasi, laporan, backup berkala, dan maintenance.
