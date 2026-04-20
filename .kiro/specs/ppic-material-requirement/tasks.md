# Rencana Implementasi: PPIC Material Requirement Check

## Ikhtisar

Implementasi modul PPIC Material Requirement Check secara bertahap, dimulai dari lapisan database (migration), kemudian model, service, controller, views, routes, hingga integrasi menu sidebar. Setiap langkah membangun di atas langkah sebelumnya dan diakhiri dengan penyambungan semua komponen.

## Tasks

- [x] 1. Buat Migration Database
  - Buat file migration `create_t_ppic_material_check_table` dengan kolom: `id`, `po_id` (FK ke `t_purchase_orders`), `po_item_id` (FK ke `t_purchase_orders_items`), `formula_id` (FK ke `t_formula`), `qty_produksi` (decimal 15,3), `netto_produk` (decimal 15,3), `overhead_type` (enum: Persentase/Nominal/None, default None), `overhead_value` (decimal 10,3, default 0), `total_produksi` (decimal 15,3), `uom_id` (nullable FK ke `m_uom`), `notes` (text nullable), `created_by` (FK ke `users`), `timestamps()`
  - Buat file migration `create_t_ppic_material_check_detail_table` dengan kolom: `id`, `check_id` (FK ke `t_ppic_material_check` dengan cascadeOnDelete), `ingredient_master_id` (FK ke `m_ingredient_master`), `formula_detail_id` (FK ke `t_formula_detail`), `percentage` (decimal 8,3), `qty_kebutuhan` (decimal 15,3), `qty_tersedia` (decimal 15,3, default 0), `status_ketersediaan` (enum: CUKUP/KURANG), `selisih_kekurangan` (decimal 15,3, default 0), `stock_reserve_id` (nullable FK ke `t_stock_reserve`), `timestamps()`
  - Jalankan `php artisan migrate` untuk memastikan kedua tabel berhasil dibuat
  - _Requirements: 9.1, 9.2_

- [x] 2. Buat Model Eloquent
  - [x] 2.1 Buat model `PpicMaterialCheck` di `app/Models/PpicMaterialCheck.php`
    - Set `$table = 't_ppic_material_check'`
    - Definisikan `$fillable`: `po_id`, `po_item_id`, `formula_id`, `qty_produksi`, `netto_produk`, `overhead_type`, `overhead_value`, `total_produksi`, `uom_id`, `notes`, `created_by`
    - Definisikan `$casts` untuk kolom decimal
    - Tambahkan relasi: `purchaseOrder()`, `poItem()`, `formula()`, `uom()`, `creator()`, `details()`
    - Implementasikan accessor `getBookingStatusAttribute()` yang mengembalikan `'Hanya Cek'`, `'Ada Booking Aktif'`, atau `'Selesai'` berdasarkan status `stock_reserve` pada detail
    - _Requirements: 9.1, 9.4_

  - [x] 2.2 Buat model `PpicMaterialCheckDetail` di `app/Models/PpicMaterialCheckDetail.php`
    - Set `$table = 't_ppic_material_check_detail'`
    - Definisikan `$fillable`: `check_id`, `ingredient_master_id`, `formula_detail_id`, `percentage`, `qty_kebutuhan`, `qty_tersedia`, `status_ketersediaan`, `selisih_kekurangan`, `stock_reserve_id`
    - Definisikan `$casts` untuk kolom decimal
    - Tambahkan relasi: `check()`, `ingredientMaster()`, `formulaDetail()`, `stockReserve()`
    - _Requirements: 9.2_

- [x] 3. Buat Service `MaterialRequirementService`
  - Buat file `app/Services/MaterialRequirementService.php` dengan namespace `App\Services`
  - [x] 3.1 Implementasikan method `getFinishGoodPos(Request $request): LengthAwarePaginator`
    - Query `t_purchase_orders` dengan filter `po_category` = Finish Good
    - Dukung filter: nomor PO, nama customer, nama produk (via join ke items), rentang tanggal PO
    - Eager load relasi: `customer`, `items.product`
    - Kembalikan hasil dengan pagination
    - _Requirements: 1.1, 1.2, 1.4_

  - [x] 3.2 Tulis property test untuk filter PO Finish Good
    - **Property 1: Filter PO Finish Good** — `getFinishGoodPos()` hanya mengembalikan PO dengan `po_category` = Finish Good
    - **Validates: Requirements 1.1**

  - [x] 3.3 Tulis property test untuk konsistensi filter pencarian PO
    - **Property 2: Filter Pencarian PO Konsisten** — semua PO yang dikembalikan memenuhi semua kriteria filter yang diberikan
    - **Validates: Requirements 1.4**

  - [x] 3.4 Implementasikan method `calculateTotalProduksi(float $qty, float $netto, string $overheadType, float $overheadValue): float`
    - Jika `overhead_type = 'None'` atau `overhead_value = 0`: `total = qty × netto`
    - Jika `overhead_type = 'Persentase'`: `total = (qty × netto) × (1 + overheadValue / 100)`
    - Jika `overhead_type = 'Nominal'`: `total = (qty × netto) + overheadValue`
    - _Requirements: 3.1, 3.2, 3.3, 3.4_

  - [x] 3.5 Tulis property test untuk kalkulasi total produksi tanpa overhead
    - **Property 5: Kalkulasi Total Produksi Tanpa Overhead** — untuk semua `qty > 0` dan `netto > 0`, ketika overhead = 0, `Total_Produksi = qty × netto`
    - **Validates: Requirements 3.1, 3.4**

  - [x] 3.6 Tulis property test untuk overhead tidak pernah mengurangi total produksi
    - **Property 6: Overhead Tidak Pernah Mengurangi Total Produksi** — untuk semua `overhead_value >= 0`, `Total_Produksi >= qty × netto`
    - **Validates: Requirements 3.2, 3.3**

  - [x] 3.7 Tulis property test untuk kesetaraan overhead persentase dan nominal
    - **Property 7: Kesetaraan Overhead Persentase dan Nominal** — hasil overhead persentase `p` harus sama dengan overhead nominal `(qty × netto × p / 100)`
    - **Validates: Requirements 3.2, 3.3**

  - [x] 3.8 Implementasikan method `fetchFormula(int $formulaId): Formula`
    - Load `Formula` beserta `details.ingredientMaster` menggunakan eager loading
    - Lempar exception jika formula tidak ditemukan atau `status != 'release'`
    - _Requirements: 1.5, 1.6, 4.1, 4.2_

  - [x] 3.9 Implementasikan method `calculateMaterialNeeds(Collection $formulaDetails, float $totalProduksi): Collection`
    - Untuk setiap `FormulaDetail`, hitung `qty_kebutuhan = (percentage / 100) × totalProduksi`
    - Kembalikan collection dengan data: `ingredient_master_id`, `formula_detail_id`, `percentage`, `qty_kebutuhan`
    - _Requirements: 5.1, 5.2, 5.3_

  - [x] 3.10 Tulis property test untuk kalkulasi kebutuhan bahan baku per item
    - **Property 8: Kalkulasi Kebutuhan Bahan Baku per Item** — setiap `qty_kebutuhan = (percentage / 100) × total_produksi`
    - **Validates: Requirements 5.1, 5.2**

  - [x] 3.11 Tulis property test untuk invariant total kebutuhan = total produksi
    - **Property 9: Invariant Total Kebutuhan = Total Produksi** — untuk formulasi dengan `total_percentage = 100%`, `SUM(qty_kebutuhan) = total_produksi`
    - **Validates: Requirements 5.4**

  - [x] 3.12 Implementasikan method `checkStockAvailability(Collection $materialNeeds): Collection`
    - Untuk setiap bahan baku, query `t_stock` dengan kondisi `status_qc = 'Release'` dan `expiry_date` belum terlewati (atau NULL)
    - Jumlahkan `qty_available` dari semua batch yang memenuhi kondisi sebagai `qty_tersedia`
    - Tetapkan `status_ketersediaan = 'CUKUP'` jika `qty_tersedia >= qty_kebutuhan`, atau `'KURANG'` jika sebaliknya
    - Hitung `selisih_kekurangan = max(0, qty_kebutuhan - qty_tersedia)`
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 6.8_

  - [x] 3.13 Tulis property test untuk status ketersediaan dan selisih konsisten
    - **Property 10: Status Ketersediaan dan Selisih Konsisten** — `CUKUP ⟺ qty_tersedia >= qty_kebutuhan`; `KURANG ⟺ qty_tersedia < qty_kebutuhan` dan `selisih_kekurangan = qty_kebutuhan - qty_tersedia > 0`
    - **Validates: Requirements 6.3, 6.4**

  - [x] 3.14 Implementasikan method `runCheck(PurchaseOrderItem $poItem, float $qtyProduksi, string $overheadType, float $overheadValue, int $userId): PpicMaterialCheck`
    - Orkestrasi seluruh proses: hitung total produksi → ambil formula → hitung kebutuhan → cek stok
    - Bungkus seluruh operasi dalam `DB::transaction()`
    - Simpan record `PpicMaterialCheck` (header sesi)
    - Simpan semua record `PpicMaterialCheckDetail` (detail per bahan baku)
    - Kembalikan instance `PpicMaterialCheck` beserta relasi `details` yang sudah di-load
    - _Requirements: 3.6, 5.5, 6.9, 9.1, 9.2, 10.5, 10.6_

- [x] 4. Checkpoint — Pastikan semua tests lulus
  - Pastikan semua unit test dan property test untuk `MaterialRequirementService` lulus, tanyakan kepada user jika ada pertanyaan.

- [x] 5. Buat Controller `PpicMaterialCheckController`
  - Buat file `app/Http/Controllers/Admin/Ppic/PpicMaterialCheckController.php` dengan namespace `App\Http\Controllers\Admin\Ppic`
  - Inject `MaterialRequirementService $service` dan `StockService $stockService` via constructor
  - [x] 5.1 Implementasikan method `index(Request $request)`
    - Panggil `$this->service->getFinishGoodPos($request)` untuk mendapatkan daftar PO dengan pagination
    - Set `$page = 'PPIC - Cek Kebutuhan Bahan Baku'`
    - Return view `pages.admin.ppic.material_check.index`
    - _Requirements: 1.1, 1.2, 1.4, 11.1_

  - [x] 5.2 Implementasikan method `create(Request $request)`
    - Ambil `po_id` dari query parameter, load PO beserta items dan formula
    - Validasi bahwa PO item memiliki `formula_id` dan formula berstatus `release`
    - Set `$page = 'PPIC - Cek Kebutuhan Bahan Baku'`
    - Return view `pages.admin.ppic.material_check.create` dengan data PO
    - _Requirements: 1.3, 1.5, 1.6, 2.1, 2.2_

  - [x] 5.3 Implementasikan method `store(Request $request)`
    - Validasi input: `po_item_id` (required, exists), `qty_produksi` (required, numeric, min:0.001), `overhead_type` (in:Persentase,Nominal,None), `overhead_value` (numeric, min:0)
    - Tambahkan validasi kondisional: jika `overhead_type = Persentase`, `overhead_value` harus antara 0–100
    - Panggil `$this->service->runCheck(...)` dalam try-catch
    - Jika berhasil, redirect ke `show` dengan pesan sukses
    - Jika gagal, redirect back dengan pesan error
    - _Requirements: 2.3, 2.4, 2.6, 2.7, 2.8, 2.9, 3.6, 9.1_

  - [x] 5.4 Implementasikan method `show(PpicMaterialCheck $check)`
    - Load relasi: `details.ingredientMaster`, `details.stockReserve.stock`, `purchaseOrder.customer`, `poItem`, `formula`
    - Untuk setiap detail dengan `status_ketersediaan = 'CUKUP'` dan belum dibooking, ambil daftar batch tersedia dari `t_stock`
    - Set `$page = 'PPIC - Cek Kebutuhan Bahan Baku'`
    - Return view `pages.admin.ppic.material_check.show`
    - _Requirements: 6.5, 6.6, 6.7, 7.1, 7.2, 7.3, 9.5_

  - [x] 5.5 Implementasikan method `history(Request $request)`
    - Query `PpicMaterialCheck` dengan eager load relasi `purchaseOrder.customer`, `poItem`, `creator`
    - Jika user adalah Admin, tampilkan semua sesi; jika PPIC, filter `created_by = auth()->id()`
    - Dukung filter: rentang tanggal, nomor PO, nama produk
    - Set `$page = 'PPIC - Riwayat Cek'`
    - Return view `pages.admin.ppic.material_check.history`
    - _Requirements: 9.3, 9.4, 9.6, 11.3, 11.4_

  - [x] 5.6 Implementasikan method `booking(Request $request, PpicMaterialCheck $check)`
    - Validasi input: `detail_id` (required, exists di `t_ppic_material_check_detail`), `stock_id` (required, exists di `t_stock`), `qty` (required, numeric, min:0.001), `keterangan` (nullable)
    - Panggil `$this->stockService->bookStock(...)` dengan `reference_no` = nomor PO
    - Jika berhasil, update `stock_reserve_id` pada record `PpicMaterialCheckDetail` yang bersangkutan
    - Bungkus dalam try-catch, redirect ke `show` dengan pesan sukses atau error
    - _Requirements: 7.2, 7.4, 7.5, 7.6, 7.7, 7.8, 7.9, 7.10, 7.12, 7.13_

  - [x] 5.7 Implementasikan method `cancelBooking(Request $request, PpicMaterialCheck $check)`
    - Validasi input: `detail_id` (required, exists di `t_ppic_material_check_detail`)
    - Load `PpicMaterialCheckDetail` beserta `stockReserve`
    - Verifikasi otorisasi: hanya pemilik sesi atau Admin yang dapat membatalkan
    - Panggil `$this->stockService->cancelBooking(...)` dalam try-catch
    - Jika berhasil, set `stock_reserve_id = null` pada detail yang bersangkutan
    - Redirect ke `show` dengan pesan sukses atau error
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6_

  - [x] 5.8 Tulis unit test untuk validasi akses dan otorisasi controller
    - Test akses halaman tanpa login → redirect ke login
    - Test akses halaman dengan role non-PPIC dan non-Admin → 403
    - **Property 12: Otorisasi Akses Berdasarkan Role** — setiap request dari pengguna tanpa role PPIC/Admin menghasilkan 403
    - **Validates: Requirements 11.1, 11.5**

  - [x] 5.9 Tulis unit test untuk validasi input `store`
    - Test `store` dengan `qty_produksi = 0` → validation error
    - Test `store` dengan `overhead_type = Persentase` dan nilai > 100 → validation error
    - **Property 3: Validasi Qty Produksi Non-Positif** — semua nilai `qty_produksi <= 0` selalu ditolak
    - **Property 4: Validasi Overhead Persentase di Luar Rentang** — nilai di luar [0, 100] selalu ditolak
    - **Validates: Requirements 2.3, 2.4, 2.6, 2.8**

  - [x] 5.10 Tulis unit test untuk isolasi data riwayat sesi per pengguna PPIC
    - **Property 13: Isolasi Data Riwayat Sesi per Pengguna PPIC** — query riwayat hanya mengembalikan sesi milik pengguna PPIC yang sedang login
    - **Validates: Requirements 11.4**

- [x] 6. Buat Views (Blade Templates)
  - Buat direktori `resources/views/pages/admin/ppic/material_check/`
  - [-] 6.1 Buat view `index.blade.php` — Daftar PO Finish Good
    - Extend layout admin yang sudah ada (ikuti pola view lain di `pages/admin/`)
    - Tampilkan tabel PO dengan kolom: nomor PO, tanggal PO, nama customer, nama produk, qty PO, status PO
    - Tambahkan form filter: nomor PO, nama customer, nama produk, rentang tanggal
    - Setiap baris memiliki tombol "Cek Kebutuhan" yang mengarah ke `create?po_id={id}`
    - Gunakan Bootstrap 3 pagination
    - _Requirements: 1.1, 1.2, 1.4_

  - [x] 6.2 Buat view `create.blade.php` — Form Input Qty Produksi
    - Tampilkan informasi PO: nomor PO, nama produk, qty PO, netto produk, nomor formulasi
    - Tampilkan peringatan jika `formula_id` null atau formula tidak berstatus `release`
    - Tampilkan peringatan jika total persentase formulasi ≠ 100%
    - Form input: `qty_produksi` (number, required), `overhead_type` (select: None/Persentase/Nominal), `overhead_value` (number, default 0), `notes` (textarea, optional)
    - Tambahkan validasi JavaScript: konfirmasi jika `qty_produksi > qty PO`
    - Tampilkan preview kalkulasi total produksi secara real-time menggunakan JavaScript
    - _Requirements: 1.3, 1.5, 1.6, 2.1, 2.2, 2.5, 3.5, 4.3, 4.4_

  - [x] 6.3 Buat view `show.blade.php` — Hasil Cek dan Booking
    - Tampilkan header sesi: nomor PO, nama produk, qty produksi, overhead, total produksi, tanggal cek
    - Tampilkan ringkasan: jumlah bahan CUKUP, jumlah bahan KURANG, status produksi dapat dimulai atau tidak
    - Tampilkan tabel detail bahan baku dengan kolom: nama bahan baku, persentase, kebutuhan qty, stok tersedia, status (badge hijau/merah), selisih kekurangan
    - Untuk bahan baku berstatus CUKUP yang belum dibooking: tampilkan tombol "Booking" yang membuka modal form booking
    - Modal booking: field qty (pre-filled dengan `qty_kebutuhan`), pilihan batch (dropdown dengan info batch, qty_available, expiry_date, supplier), keterangan
    - Untuk bahan baku yang sudah dibooking: tampilkan badge "SUDAH DIBOOKING" dan tombol "Batalkan Booking"
    - _Requirements: 6.5, 6.6, 6.7, 7.1, 7.2, 7.3, 7.7, 8.1_

  - [x] 6.4 Buat view `history.blade.php` — Riwayat Sesi Cek
    - Tampilkan tabel riwayat dengan kolom: tanggal cek, nomor PO, nama produk, qty produksi, total produksi, jumlah bahan CUKUP, jumlah bahan KURANG, status booking (badge)
    - Tambahkan form filter: rentang tanggal, nomor PO, nama produk, status booking
    - Setiap baris memiliki tombol "Detail" yang mengarah ke `show`
    - Gunakan Bootstrap 3 pagination
    - _Requirements: 9.3, 9.4, 9.6_

- [x] 7. Daftarkan Routes di `routes/web.php`
  - Tambahkan group route PPIC di dalam group middleware `auth` dan prefix `admin`
  - Daftarkan semua 7 route sesuai desain:
    - `GET admin/ppic/material-check` → `index` (name: `ppic.material-check.index`)
    - `GET admin/ppic/material-check/history` → `history` (name: `ppic.material-check.history`)
    - `GET admin/ppic/material-check/create` → `create` (name: `ppic.material-check.create`)
    - `POST admin/ppic/material-check` → `store` (name: `ppic.material-check.store`)
    - `GET admin/ppic/material-check/{check}` → `show` (name: `ppic.material-check.show`)
    - `POST admin/ppic/material-check/{check}/booking` → `booking` (name: `ppic.material-check.booking`)
    - `POST admin/ppic/material-check/{check}/cancel-booking` → `cancelBooking` (name: `ppic.material-check.cancel-booking`)
  - Pastikan route `/history` didaftarkan **sebelum** route `/{check}` untuk menghindari konflik parameter
  - _Requirements: 11.1, 11.2_

- [x] 8. Checkpoint — Pastikan semua tests lulus
  - Pastikan semua unit test dan property test lulus, tanyakan kepada user jika ada pertanyaan.

- [x] 9. Tambahkan Menu Sidebar PPIC
  - Buka `resources/views/widget/admin/sidebar.blade.php`
  - Tambahkan entri menu PPIC menggunakan permission `ppic.material-check.view`:
    - Group menu `<li class="has_sub">` dengan label "PPIC" dan ikon `fa fa-tasks`
    - Sub-menu "Cek Kebutuhan Bahan Baku" → `route('ppic.material-check.index')`
    - Sub-menu "Riwayat Cek" → `route('ppic.material-check.history')`
    - Gunakan helper `isActive($page, [...])` untuk highlight menu aktif
  - Daftarkan 5 permission baru di sistem Spatie Permission (via seeder atau langsung di database):
    - `ppic.material-check.view` (Role: PPIC, Admin)
    - `ppic.material-check.create` (Role: PPIC)
    - `ppic.material-check.booking` (Role: PPIC)
    - `ppic.material-check.cancel-booking` (Role: PPIC, Admin)
    - `ppic.material-check.view-all` (Role: Admin)
  - _Requirements: 1.7, 11.1, 11.2, 11.3_

- [x] 10. Final Checkpoint — Pastikan semua tests lulus
  - Pastikan semua unit test, property test, dan integration test lulus
  - Verifikasi alur end-to-end: pilih PO → input qty → cek kebutuhan → booking → lihat riwayat → batalkan booking
  - Tanyakan kepada user jika ada pertanyaan.

## Catatan

- Task yang ditandai `*` bersifat opsional dan dapat dilewati untuk implementasi MVP yang lebih cepat
- Setiap task mereferensikan requirements spesifik untuk keterlacakan
- Property test menggunakan library **Eris** (PHP property-based testing untuk PHPUnit), dikonfigurasi minimum 100 iterasi
- Checkpoint memastikan validasi bertahap sebelum melanjutkan ke komponen berikutnya
- Route `/history` harus didaftarkan sebelum `/{check}` untuk menghindari konflik routing Laravel
- Semua operasi booking dan cancel booking sudah menggunakan `DB::transaction()` dan `lockForUpdate()` melalui `StockService` yang sudah ada
