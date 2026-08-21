# Runbook Operasional

## Deployment

1. Siapkan `.env` dari secret manager; production wajib `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, database least-privilege, dan cookie secure.
2. Jalankan `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan storage:link`, `npm ci`, dan `npm run build`.
3. Cache konfigurasi/route/view setelah environment benar: `php artisan config:cache`, `route:cache`, dan `view:cache`.
4. Pastikan web server mengarah ke `public/`, HTTPS aktif, permission `storage/` dan `bootstrap/cache` benar, serta endpoint `/up` dipantau.
5. Verifikasi `public/storage` adalah symbolic link ke `storage/app/public` setelah `storage:link`; target harus dapat dibaca web server dan writable saat upload cover digunakan. Link ini di-ignore Git dan tidak boleh dicommit.

## Scheduler

Tambahkan cron berikut pada host aplikasi:

```cron
* * * * * cd /path/aplikasi && php artisan schedule:run >> /dev/null 2>&1
```

Command overdue yang dijalankan harian: `php artisan loans:mark-overdue`.

Perintah ini merekonsiliasi status tersimpan: pinjaman aktif yang jatuh tempo sebelum hari ini menjadi `terlambat`, pinjaman aktif yang jatuh tempo hari ini atau setelahnya menjadi `dipinjam`, dan pinjaman yang sudah kembali menjadi `dikembalikan`.

## Backup dan restore

- Backup database: `php artisan database:backup --path=/secure/backups`.
- Simpan backup di lokasi terenkripsi dengan retention yang disepakati; jangan simpan credential database dalam command atau repository.
- Backup `storage/app/public` jika cover buku digunakan.
- Restore hanya melalui CLI maintenance window dari backup di `storage/app/backups`: `php artisan database:restore perpus-YYYY-MM-DD_HH-mm-ss.sql --force`. Path di luar direktori backup aplikasi ditolak untuk mencegah eksekusi SQL arbitrer.
- Restore memakai client MySQL tanpa password di argumen proses. Sediakan kredensial untuk akun service melalui `~/.my.cnf` (section `[client]`, permission disarankan `0600`) atau mekanisme credential file yang setara; jangan commit file tersebut.
- Backup database sebelum restore, hentikan akses aplikasi selama proses, dan lakukan restore drill berkala pada environment terisolasi serta catat RPO/RTO.
- Restore bersifat destruktif. Pastikan file SQL telah diverifikasi dan gunakan `--force` hanya pada maintenance window yang disetujui.

## Keamanan dan monitoring

- Gunakan HTTPS, `APP_DEBUG=false`, secure/HTTP-only cookie, secret manager, dan dependency update terjadwal.
- Pantau `/up`, HTTP 5xx, latency, disk, database, storage, scheduler, serta error log. Aktifkan log rotation.
- Audit log tersedia untuk perubahan administratif; jangan masukkan password atau PII yang tidak diperlukan ke log.
- Jika terjadi insiden, hentikan akses admin, simpan log, identifikasi release terakhir, rollback sesuai prosedur, lalu lakukan restore hanya setelah backup kondisi insiden dibuat.

## Verifikasi sebelum go-live

Jalankan `php artisan test`, `vendor/bin/pint --test`, `npm run build`, fresh migration/seed pada staging, smoke test katalog/gate, transaksi stok, export, backup/restore, dan cek security headers.
