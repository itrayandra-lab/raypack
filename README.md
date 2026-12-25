# Raypack ERP

Sistem Manajemen Penjualan, Pembelian & Keuangan Packaging (sesuai PRD v1.1).

## Alur dokumen
Quotation → PO Customer → PO Supplier → Surat Jalan → Invoice → Laporan (Keuntungan, JIS/Infak, Zizah)

## Instalasi
1. `composer install` dan `npm ci`
2. `cp .env.example .env` lalu `php artisan key:generate`
3. Buat database `raypack_db` (utf8mb4_unicode_ci), atur kredensial di `.env`
4. `php artisan migrate`
5. `php artisan raypack:install` membuat role (owner, sales, purchasing, finance) dan 4 akun awal,
   hanya jika belum ada user. Password awal dari `SEED_PASSWORD` (default `password`);
   ganti lewat menu **Ganti password**. (`db:seed` sengaja dimatikan di `routes/console.php`.)
6. `php artisan storage:link`
7. `npm run build` (atau `npm run dev` saat mengembangkan)

## Test
`php artisan test` (memakai sqlite in-memory, tidak menyentuh `raypack_db`).
