# Raypack ERP

Sistem Manajemen Penjualan, Pembelian & Keuangan Packaging (sesuai PRD v1.1).

## Alur dokumen
Quotation → PO Customer → PO Supplier → Surat Jalan → Invoice → Laporan (Keuntungan, JIS/Infak, Zizah)

## Instalasi
1. `composer install`
2. `cp .env.example .env` lalu `php artisan key:generate`
3. Buat database `raypack_db` (utf8mb4_unicode_ci), atur kredensial di `.env`
4. `php artisan migrate`
5. `php artisan db:seed` — membuat role (owner, sales, purchasing, finance) dan 4 akun awal.
   Password awal diambil dari `SEED_PASSWORD` (default `password`). Ganti setelah login pertama.
6. `php artisan storage:link`

## Test
`php artisan test` (memakai sqlite in-memory, tidak menyentuh `raypack_db`).
