# Log System Queue Setup

Log System menggunakan Laravel Queue untuk mengirim log secara asynchronous (non-blocking) supaya tidak menghambat proses aplikasi.

## Konfigurasi Queue

Queue sudah dikonfigurasi di `.env`:

```env
QUEUE_CONNECTION=database
```

## Menjalankan Queue Worker

### Development (Manual)

Jalankan queue worker di terminal terpisah:

```bash
php artisan queue:work --queue=default --tries=3
```

### Production (Supervisor)

Buat file konfigurasi supervisor `/etc/supervisor/conf.d/erp-worker.conf`:

```ini
[program:erp-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/erp/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasflimit=3600
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/erp/storage/logs/worker.log
stopwaitsecs=3600
```

Reload supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start erp-worker:*
```

## Cara Kerja

1. Aplikasi memanggil `LogSystemHelper::info()` atau method lainnya
2. LogSystemHelper membuat job `SendLogToSystemJob` dan memasukkan ke queue
3. Aplikasi langsung melanjutkan proses tanpa menunggu
4. Queue worker mengambil job dari queue dan mengirim log ke Log System
5. Jika gagal, log akan disimpan ke local log sebagai fallback

## Keuntungan Menggunakan Queue

- **Non-blocking**: Aplikasi tidak menunggu response dari Log System
- **Performance**: Request user lebih cepat karena tidak ada delay
- **Reliability**: Jika Log System down, job akan di-retry otomatis
- **Scalability**: Bisa menambah worker untuk handle load tinggi

## Monitoring Queue

### Lihat Jobs di Queue

```bash
php artisan queue:monitor
```

### Lihat Failed Jobs

```bash
php artisan queue:failed
```

### Retry Failed Jobs

```bash
# Retry semua failed jobs
php artisan queue:retry all

# Retry specific job
php artisan queue:retry {job-id}
```

### Clear Failed Jobs

```bash
php artisan queue:flush
```

## Testing

Test apakah queue bekerja dengan baik:

```bash
# Terminal 1: Jalankan queue worker
php artisan queue:work

# Terminal 2: Test logging
php test-queue-logging.php
```

## Troubleshooting

### Jobs Tidak Diproses

1. Pastikan queue worker berjalan: `ps aux | grep "queue:work"`
2. Check database table `jobs` apakah ada jobs pending
3. Check `failed_jobs` table untuk jobs yang gagal

### Jobs Gagal Terus

1. Check log di `storage/logs/laravel.log`
2. Pastikan Log System server running
3. Verify konfigurasi di `.env`

### Queue Worker Mati

1. Gunakan supervisor untuk auto-restart
2. Check memory limit di `php.ini`
3. Gunakan `--max-time` dan `--max-jobs` untuk restart worker secara berkala

## Tips

- Gunakan `--queue=default` untuk specify queue name
- Gunakan `--tries=3` untuk retry failed jobs
- Gunakan `--timeout=60` untuk set job timeout
- Gunakan `--sleep=3` untuk delay antar job processing
- Monitor worker dengan `supervisor` atau `systemd`
