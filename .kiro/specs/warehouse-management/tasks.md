# Implementation Plan: Warehouse Management System

## Overview

Implementasi modul WMS (Warehouse Management System) untuk Laravel PHP, mencakup tiga gudang (Bahan Baku, Bahan Pengemas, Produk Jadi), proses QC, booking PPIC, dan pengeluaran stok. Urutan task mengikuti dependency: migrations → models → helpers → controllers → views → routes → sidebar.

## Tasks

- [x] 1. Database Migrations
  - [x] 1.1 Buat migration `t_stock`
    - Buat file migration `create_t_stock_table` dengan semua kolom sesuai schema di requirements
    - Kolom: `id`, `batch_number` (unique), `item_type`, `item_id`, `supplier_id`, `warehouse_id`, `warehouses_category` (enum), `item_category`, `uom_id`, `date_in`, `expiry_date`, `qty_total`, `qty_available`, `qty_reserved`, `status_qc` (enum, default 'Check QC'), `coa_id`, `po_reference`, `note`, `last_updated`, `created_by`, `timestamps`
    - Tambahkan index pada `batch_number`, `status_qc`, `warehouses_category`, `expiry_date`
    - _Requirements: 2.4, 3.7, 6.1, 14.1_

  - [x] 1.2 Buat migration `t_stock_coa`
    - Buat file migration `create_t_stock_coa_table` dengan kolom: `id`, `stock_id` (FK ke t_stock), `expired_date`, `file_path`, `created_by`, `timestamps`
    - _Requirements: 2.10, 5.11_

  - [x] 1.3 Buat migration `t_stock_movement`
    - Buat file migration `create_t_stock_movement_table` dengan kolom: `id`, `transaction_date`, `batch_number`, `stock_id` (FK ke t_stock), `movement_type` (enum: Masuk, Keluar, Sampling, Reject, Stok Awal), `qty_change` (decimal, positif/negatif), `reference_no`, `notes`, `created_by` (FK ke users), `timestamps`
    - Tambahkan index pada `stock_id`, `movement_type`, `transaction_date`
    - _Requirements: 2.5, 5.5, 7.3, 14.5_

  - [x] 1.4 Buat migration `t_stock_reserve`
    - Buat file migration `create_t_stock_reserve_table` dengan kolom: `id`, `stock_id` (FK ke t_stock), `qty_number` (decimal), `requester_id` (FK ke users), `status` (enum: Pending, Consumed, Cancelled, default Pending), `reference_no`, `keterangan`, `timestamps`
    - Tambahkan index pada `stock_id`, `status`
    - _Requirements: 8.5, 8.3_

- [x] 2. Models dengan Relationships
  - [x] 2.1 Buat model `Stock` (t_stock)
    - Buat `app/Models/Stock.php` dengan `$table = 't_stock'`, `$fillable` semua kolom, cast untuk decimal qty dan enum status_qc
    - Tambahkan relationships: `belongsTo` ke `Supplier`, `Warehouse`, `Uom`, `IngredientsTechnical`; `hasMany` ke `StockMovement`, `StockReserve`; `hasOne` ke `StockCoa`
    - Tambahkan scope: `scopeRelease()`, `scopeCheckQc()`, `scopeByWarehouseCategory($category)`, `scopeExpiringSoon($days)`
    - _Requirements: 6.1, 6.4, 6.5_

  - [x] 2.2 Buat model `StockCoa` (t_stock_coa)
    - Buat `app/Models/StockCoa.php` dengan `$table = 't_stock_coa'`, `$fillable`, relationship `belongsTo` ke `Stock`
    - _Requirements: 2.10, 5.11_

  - [x] 2.3 Buat model `StockMovement` (t_stock_movement)
    - Buat `app/Models/StockMovement.php` dengan `$table = 't_stock_movement'`, `$fillable`, cast untuk `qty_change`
    - Tambahkan relationship `belongsTo` ke `Stock` dan `User` (created_by)
    - _Requirements: 2.5, 7.3, 14.5_

  - [x] 2.4 Buat model `StockReserve` (t_stock_reserve)
    - Buat `app/Models/StockReserve.php` dengan `$table = 't_stock_reserve'`, `$fillable`, cast untuk enum status
    - Tambahkan relationship `belongsTo` ke `Stock` dan `User` (requester_id)
    - Tambahkan scope: `scopePending()`, `scopeByRequester($userId)`
    - _Requirements: 8.5, 8.10_

- [x] 3. Helper / Service Classes
  - [x] 3.1 Buat `BatchCodeGenerator` helper
    - Buat `app/Helpers/BatchCodeGenerator.php` dengan method `generate(string $prefix, int $jumlahKemasan, \Carbon\Carbon $tanggal): array`
    - Logic: ambil MMYY dari tanggal, cari nomor urut terakhir di bulan tersebut dari `t_stock.batch_number` dengan prefix yang sama, increment, generate array kode batch dengan huruf kemasan (A, B, C, ..., Z, AA, AB, ...)
    - Pastikan kode yang dihasilkan unik; jika sudah ada di DB, increment nomor urut
    - Prefix BB untuk Bahan Baku, BK untuk Bahan Pengemas; Produk Jadi menggunakan nomor batch produksi (tidak di-generate)
    - _Requirements: 3.1, 3.2, 3.4, 3.5, 3.6, 3.7_

  - [ ]* 3.2 Tulis unit test untuk `BatchCodeGenerator`
    - Test format kode batch BB dan BK sesuai spesifikasi (BB0426-001A, BB0426-001B)
    - Test huruf kemasan lebih dari 26 (AA, AB, ...)
    - Test nomor urut reset di bulan baru
    - Test uniqueness: kode yang sudah ada di DB di-skip
    - _Requirements: 3.1, 3.2, 3.5, 3.6_

  - [x] 3.3 Buat `UnitConverter` helper
    - Buat `app/Helpers/UnitConverter.php` dengan method `toLowest(float $value, string $uom): float` dan `fromLowest(float $value, string $uom): float`
    - Konversi: kg → gr (×1000), L → ml (×1000), gr → gr (×1), ml → ml (×1), pcs → pcs (×1)
    - Throw `InvalidArgumentException` jika satuan tidak dikenali
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.6_

  - [ ]* 3.4 Tulis unit test untuk `UnitConverter`
    - Test round-trip: `fromLowest(toLowest(v, 'kg'), 'kg') === v` untuk semua nilai positif
    - Test round-trip untuk satuan L/ml
    - Test exception untuk satuan tidak valid
    - _Requirements: 4.1, 4.2, 4.6 (Property: Round-Trip Konversi Satuan dari Requirements 14)_

  - [x] 3.5 Buat `StockService` untuk operasi qty atomik
    - Buat `app/Services/StockService.php` dengan method:
      - `receiveStock(array $data, int $userId): Stock` — simpan penerimaan, generate batch, konversi satuan, buat StockMovement 'Masuk', dalam DB transaction
      - `processSampling(Stock $stock, float $qty, int $userId): void` — kurangi qty_total, buat StockMovement 'Sampling', dalam DB transaction
      - `updateQcStatus(Stock $stock, string $status, int $userId): void` — update status_qc, hitung ulang qty_available, buat StockMovement jika Reject, dalam DB transaction
      - `bookStock(Stock $stock, float $qty, string $referenceNo, string $keterangan, int $userId): StockReserve` — tambah qty_reserved, kurangi qty_available, buat StockReserve, dalam DB transaction dengan row-level lock
      - `cancelBooking(StockReserve $reserve, int $userId): void` — kurangi qty_reserved, kembalikan qty_available, update status Cancelled, dalam DB transaction
      - `releaseStock(StockReserve $reserve, float $qty, string $referenceNo, int $userId): void` — proses pengeluaran dari booking, kurangi qty_available dan qty_reserved, buat StockMovement 'Keluar', update reserve status Consumed, dalam DB transaction
      - `directRelease(Stock $stock, float $qty, string $referenceNo, int $userId): void` — pengeluaran langsung (RND), hanya kurangi qty_available, buat StockMovement 'Keluar', dalam DB transaction
    - Semua method validasi: qty tidak negatif, status QC harus Release untuk booking/pengeluaran, expiry_date belum lewat
    - _Requirements: 7.2, 7.3, 8.3, 8.4, 8.8, 14.4, 14.5, 14.6_

- [x] 4. Controllers
  - [x] 4.1 Buat `GudangBBController` (Gudang Bahan Baku)
    - Buat `app/Http/Controllers/Admin/Warehouse/GudangBBController.php`
    - Method `pembelian(Request $request)`: tampilkan daftar PO dari modul Purchasing dengan filter kategori Bahan Baku
    - Method `index(Request $request)`: daftar stok warehouses_category = 'Gudang Bahan Baku' dengan filter status_qc, supplier, rentang tanggal; support pencarian batch/item
    - Method `create()`: form penerimaan baru (manual atau dari PO)
    - Method `store(Request $request)`: validasi input, panggil `StockService::receiveStock()` dengan prefix 'BB', set warehouses_category otomatis
    - Method `show(Stock $stock)`: detail stok + riwayat StockMovement
    - Method `pengeluaran(Request $request)`: daftar booking Pending + form pengeluaran langsung RND
    - Method `prosesKeluar(Request $request)`: panggil `StockService::releaseStock()` atau `directRelease()`
    - _Requirements: 1.3, 2.1, 2.2, 2.3, 6.1, 6.2, 6.3, 7.1, 7.2, 9.1, 13.1_

  - [x] 4.2 Buat `GudangBKController` (Gudang Bahan Pengemas)
    - Buat `app/Http/Controllers/Admin/Warehouse/GudangBKController.php`
    - Struktur method identik dengan `GudangBBController` tapi untuk warehouses_category = 'Gudang Bahan Pengemas' dan prefix 'BK'
    - Sub-kategori item dibatasi sesuai Req 9.4 (Case Botol, Tube, Pot, Pouch, Sachet, Jerigen, Dus, Stiker, Sheet Mask, Plastik Shrink, Spons)
    - _Requirements: 1.4, 2.1, 9.2, 9.4, 13.2_

  - [x] 4.3 Buat `GudangPJController` (Gudang Produk Jadi)
    - Buat `app/Http/Controllers/Admin/Warehouse/GudangPJController.php`
    - Method `index()`, `create()`, `store()`, `show()`, `pengeluaran()`, `prosesKeluar()`
    - `store()`: gunakan nomor batch produksi sebagai batch_number (tidak di-generate), validasi duplikasi batch, set warehouses_category = 'Gudang Produk Jadi'
    - Tidak ada sub-menu Pembelian untuk Gudang PJ
    - _Requirements: 1.2, 10.1, 10.2, 10.3, 10.4, 10.5_

  - [x] 4.4 Buat `QcController` (Quality Control)
    - Buat `app/Http/Controllers/Admin/Warehouse/QcController.php`
    - Method `antrian(Request $request)`: daftar stok status_qc IN ('Check QC', 'Karantina')
    - Method `prosesQc(Stock $stock)`: form proses QC (sampling + update status)
    - Method `updateQc(Request $request, Stock $stock)`: validasi, panggil `StockService::processSampling()` dan/atau `updateQcStatus()`, upload COA ke t_stock_coa
    - Method `riwayat(Request $request)`: daftar stok yang sudah diproses QC (status Release/Tolak)
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 5.7, 5.8, 5.10, 5.11, 5.12_

  - [x] 4.5 Buat `PpicBookingController` (Booking PPIC)
    - Buat `app/Http/Controllers/Admin/Warehouse/PpicBookingController.php`
    - Method `index(Request $request)`: daftar booking aktif milik user PPIC yang login
    - Method `store(Request $request)`: validasi, panggil `StockService::bookStock()`
    - Method `cancel(StockReserve $reserve)`: panggil `StockService::cancelBooking()`
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7, 8.8, 8.10, 8.11_

  - [x] 4.6 Buat `StockMovementController` (Riwayat Pergerakan Stok)
    - Buat `app/Http/Controllers/Admin/Warehouse/StockMovementController.php`
    - Method `index(Request $request)`: laporan StockMovement dengan filter tanggal, gudang, movement_type, item; support export Excel
    - _Requirements: 12.2, 12.5_

  - [x] 4.7 Buat `StokAwalController` (Input Stok Awal)
    - Buat `app/Http/Controllers/Admin/Warehouse/StokAwalController.php`
    - Method `create()`: form input stok awal dengan opsi set status_qc langsung ke Release
    - Method `store(Request $request)`: validasi, buat Stock dengan movement_type = 'Stok Awal', hanya untuk Role_Admin
    - _Requirements: 11.1, 11.2, 11.3, 11.4_

- [x] 5. Views
  - [x] 5.1 Buat views Gudang Bahan Baku
    - `resources/views/pages/admin/warehouse/gudang_bb/pembelian.blade.php` — tabel daftar PO dengan status penerimaan
    - `resources/views/pages/admin/warehouse/gudang_bb/index.blade.php` — tabel stok dengan filter, badge status QC, indikator kedaluwarsa, badge STOK HABIS
    - `resources/views/pages/admin/warehouse/gudang_bb/create.blade.php` — form penerimaan (pilih PO atau manual), input kemasan, qty, satuan, tanggal, sub-kategori, upload COA
    - `resources/views/pages/admin/warehouse/gudang_bb/show.blade.php` — detail stok + tabel riwayat StockMovement + tabel booking aktif
    - `resources/views/pages/admin/warehouse/gudang_bb/pengeluaran.blade.php` — tabel booking Pending + form pengeluaran langsung RND
    - _Requirements: 1.2, 6.1, 6.5, 6.6, 6.8, 6.9, 7.1, 13.4, 13.5_

  - [x] 5.2 Buat views Gudang Bahan Pengemas
    - `resources/views/pages/admin/warehouse/gudang_bk/pembelian.blade.php`
    - `resources/views/pages/admin/warehouse/gudang_bk/index.blade.php`
    - `resources/views/pages/admin/warehouse/gudang_bk/create.blade.php`
    - `resources/views/pages/admin/warehouse/gudang_bk/show.blade.php`
    - `resources/views/pages/admin/warehouse/gudang_bk/pengeluaran.blade.php`
    - Struktur identik dengan Gudang BB, sub-kategori disesuaikan untuk Bahan Pengemas
    - _Requirements: 1.4, 9.4_

  - [x] 5.3 Buat views Gudang Produk Jadi
    - `resources/views/pages/admin/warehouse/gudang_pj/index.blade.php`
    - `resources/views/pages/admin/warehouse/gudang_pj/create.blade.php` — form input produk jadi dengan field nomor batch produksi
    - `resources/views/pages/admin/warehouse/gudang_pj/show.blade.php`
    - `resources/views/pages/admin/warehouse/gudang_pj/pengeluaran.blade.php`
    - _Requirements: 10.1, 10.5_

  - [x] 5.4 Buat views Quality Control
    - `resources/views/pages/admin/warehouse/qc/antrian.blade.php` — tabel antrian QC dengan badge status (Check QC / Karantina)
    - `resources/views/pages/admin/warehouse/qc/proses.blade.php` — form sampling (qty sampel, catatan) + pilihan status (Release/Tolak/Karantina) + upload COA
    - `resources/views/pages/admin/warehouse/qc/riwayat.blade.php` — tabel riwayat QC dengan hasil dan timestamp
    - _Requirements: 5.1, 5.2, 5.3, 5.12_

  - [x] 5.5 Buat views PPIC Booking
    - `resources/views/pages/admin/warehouse/ppic/booking.blade.php` — tabel daftar stok Release + form booking (qty, referensi produksi, keterangan) + tabel booking aktif dengan tombol Batalkan
    - _Requirements: 8.1, 8.2, 8.10_

  - [x] 5.6 Buat views Stock Movement & Stok Awal
    - `resources/views/pages/admin/warehouse/stock_movement/index.blade.php` — tabel laporan dengan filter dan tombol export Excel
    - `resources/views/pages/admin/warehouse/stok_awal/create.blade.php` — form input stok awal dengan opsi status QC
    - _Requirements: 11.1, 12.2, 12.5_

- [x] 6. Routes
  - [x] 6.1 Daftarkan semua routes warehouse di `routes/web.php`
    - Import semua controller baru di bagian use statements
    - Buat route group dengan middleware `auth` dan prefix `admin/warehouse`
    - Gudang BB: `GET /gudang-bb/pembelian`, `GET /gudang-bb`, `GET /gudang-bb/create`, `POST /gudang-bb`, `GET /gudang-bb/{stock}`, `GET /gudang-bb/pengeluaran`, `POST /gudang-bb/keluar`
    - Gudang BK: route identik dengan prefix `gudang-bk`
    - Gudang PJ: route tanpa pembelian, prefix `gudang-pj`
    - QC: `GET /qc/antrian`, `GET /qc/proses/{stock}`, `POST /qc/update/{stock}`, `GET /qc/riwayat`
    - PPIC: `GET /ppic/booking`, `POST /ppic/booking`, `POST /ppic/booking/{reserve}/cancel`
    - Stock Movement: `GET /stock-movement`
    - Stok Awal: `GET /stok-awal/create`, `POST /stok-awal`
    - Beri nama route yang konsisten (misal: `warehouse.gudang-bb.index`)
    - _Requirements: 1.1, 1.8_

- [x] 7. Sidebar Menu Updates
  - [x] 7.1 Tambahkan menu grup Gudang ke sidebar
    - Edit `resources/views/widget/admin/sidebar.blade.php`
    - Tambahkan tiga grup menu terpisah: "Gudang Bahan Baku", "Gudang Bahan Pengemas", "Gudang Produk Jadi"
    - Setiap grup BB dan BK memiliki sub-menu: Pembelian, Penerimaan/Stok Masuk, Stok
    - Grup PJ memiliki sub-menu: Penerimaan, Stok
    - Tambahkan grup "Quality Control" dengan sub-menu: Antrian QC, Proses QC, Riwayat QC
    - Gunakan `@can` directive untuk kontrol visibilitas per permission
    - _Requirements: 1.1, 1.2, 1.8, 1.9_

- [x] 8. Checkpoint Final
  - Pastikan semua migration dapat dijalankan dengan `php artisan migrate` tanpa error
  - Pastikan semua route terdaftar dengan `php artisan route:list | grep warehouse`
  - Pastikan semua views dapat dirender tanpa error Blade
  - Tanyakan kepada user jika ada pertanyaan sebelum melanjutkan

## Notes

- Task bertanda `*` bersifat opsional dan dapat dilewati untuk MVP yang lebih cepat
- Semua operasi qty (booking, pengeluaran, sampling) HARUS menggunakan DB transaction via `StockService`
- Row-level locking (`lockForUpdate()`) wajib digunakan di `StockService` untuk mencegah race condition (Req 14.4)
- Semua qty disimpan dalam satuan terendah (gr/ml); konversi dilakukan di `UnitConverter` sebelum simpan
- Kode batch Produk Jadi tidak di-generate otomatis — menggunakan nomor batch produksi dari input user
- Permission didaftarkan manual melalui UI sistem permission yang sudah ada
