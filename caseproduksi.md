# Case Produksi — PPIC Material Check (Penimbangan)

## Skenario

PO dengan qty **1000 unit** produk, akan diproduksi dalam **2 sesi penimbangan**:

| Sesi | Qty Produksi | Overhead |
|------|-------------|----------|
| 1    | 500 unit    | + overhead |
| 2    | 500 unit    | + overhead |

Setiap sesi adalah satu record di `t_ppic_material_check`.

---

## Alur

1. **Buka** `ppic/material-check/create?po_id=5` → muncul form.
2. **Sesi 1**: isi `qty_produksi = 500`, pilih overhead (Persentase/Nominal/None), submit → tersimpan sebagai `PpicMaterialCheck` #1.
3. **Sesi 2**: buka form lagi (dengan `po_id=5` yang sama), isi `qty_produksi = 500` + overhead, submit → tersimpan sebagai `PpicMaterialCheck` #2.

---

## Perhitungan (dari `MaterialRequirementService`)

```
total_produksi = (qty_produksi × netto_produk) + overhead
```

- **Overhead None / 0**: `total = qty × netto`
- **Overhead Persentase**: `total = (qty × netto) × (1 + pct/100)`
- **Overhead Nominal**: `total = (qty × netto) + nominal`

Kebutuhan tiap material:
```
qty_kebutuhan = (percentage / 100) × total_produksi
```

---

## Struktur Data

### Header (`t_ppic_material_check`)

| Field | Sesi 1 | Sesi 2 |
|-------|--------|--------|
| `po_id` | 5 | 5 |
| `po_item_id` | (dari PO) | (sama) |
| `formula_id` | (dari PO) | (sama) |
| `qty_produksi` | 500 | 500 |
| `overhead_type` | sesuai pilihan | sesuai pilihan |
| `overhead_value` | sesuai input | sesuai input |
| `total_produksi` | hasil hitung | hasil hitung |
| `created_by` | user login | user login |

### Detail (`t_ppic_material_check_detail`)

Per header → N baris (tiap bahan baku dari formula).

| Field | Penjelasan |
|-------|-----------|
| `check_id` | FK ke header sesi |
| `ingredient_master_id` | Bahan baku |
| `formula_detail_id` | Dari formula |
| `percentage` | % dari formula |
| `qty_kebutuhan` | `(% / 100) × total_produksi` sesi tsb |
| `status_ketersediaan` | `CUKUP` / `KURANG` |
| `selisih_kekurangan` | max(0, kebutuhan - stok) |

---

## Booking Stok (setelah check)

### Mekanisme

Per detail bisa di-booking dari batch stok (`t_stock`):
- **Multi-batch**: pilih beberapa batch sekaligus (FEFO — First Expiry First Out)
- **Single booking**: pilih 1 batch (legacy)

Booking akan:
1. Kurangi `qty_available` di `t_stock`
2. Tambah `qty_reserved` di `t_stock`
3. Buat `StockReserve` status `Pending`

Setiap sesi bookingnya independen — Sesi 1 booking stok untuk 500 unit, Sesi 2 booking stok untuk 500 unit sisanya.

### Flow Booking (Frontend)

1. Tombol **"Booking Sekarang"** → buka modal `#modal-alokasi-{detailId}`
2. Saat modal `shown.bs.modal`:
   - Fetch semua batch FEFO via `get-batches-cascade` API
   - Populate Select2 pertama, auto-select batch FEFO pertama
   - Auto-fill qty = min(stok batch, sisa kebutuhan)
   - Cascade (tambah baris batch) jika stok batch tidak cukup
3. User bisa:
   - Tambah batch lain manual
   - Hapus batch row
   - Ubah qty (real-time update total alokasi + status)
4. Submit → AJAX POST ke `booking-multi`:
   - Validasi total ≤ kebutuhan (+ toleransi 1%)
   - Dalam DB transaction: book semua batch via `StockService::bookStock()`
   - Update detail: `status_ketersediaan = CUKUP`, `selisih_kekurangan = 0`
   - Reload halaman

### Flow Cancel Booking

1. Tombol **"Batalkan Booking"** (merah, X) → konfirmasi SweetAlert2
2. POST ke `cancel-booking`:
   - Cari semua `StockReserve` untuk detail ini
   - `StockService::cancelBooking()`: restore `qty_available`, kurangi `qty_reserved`, ubah status `Cancelled`
   - Recalculate stok: query ulang stok gudang → update `status_ketersediaan` dan `selisih_kekurangan`
   - Reset `stock_reserve_id = null`
   - Reload halaman

### Flow Refresh Stok

1. Tombol **"Refresh Stok"** di header → konfirmasi SweetAlert2
2. POST ke `refresh-stock`:
   - Untuk setiap detail: query total `qty_available` (Release, belum expired)
   - Jika detail punya `Pending` reserve: **tambah kembali** qty reserved ke stok gudang (fairness check)
   - Update `status_ketersediaan` (CUKUP/KURANG) dan `selisih_kekurangan`
   - Reload halaman

---

## Catatan

- PPIC bisa membuat banyak sesi untuk PO yang sama (tidak dibatasi).
- `booking_status` per sesi: `Hanya Cek`, `Ada Booking Aktif`, atau `Selesai`.
- Bahan yang `KURANG` bisa dibuatkan PR (Purchase Request) langsung dari form.
- Overhead bisa berbeda tiap sesi (misal sesi 1 pakai 5% overhead, sesi 2 pakai 3%).

---

## Perubahan yang Sudah Dilakukan

### 1. Formula Search — Select2
- **File**: `resources/views/pages/admin/ppic/material_check/show.blade.php`
- **Perubahan**: Tambah CDN Select2 (CSS + JS) di `_styles.blade.php` dan `_scripts.blade.php`
- **Dampak**: Search formula pakai Select2 dengan AJAX, cari semua formula (tidak cuma release)

### 2. Refresh Stok — SweetAlert2
- **File**: `resources/views/pages/admin/ppic/material_check/show.blade.php`
- **Perubahan**: Tombol Refresh Stok pake SweetAlert2 konfirmasi + AJAX, bukan form submit biasa
- **Dampak**: Konfirmasi dulu sebelum refresh, loading state, reload otomatis

### 3. PR Progress — Progress Tree
- **File**: `app/Http/Controllers/Admin/Ppic/PpicMaterialCheckController.php`
- **Perubahan**: Method `getPrProgress()` — menampilkan 7-step progress tree
- **Dampak**: PR Progress bisa dilihat per item di material check

### 4. PR Progress — Step Baru "Sedang Dikirim oleh Supplier"
- **File**: `app/Http/Controllers/Admin/Ppic/PpicMaterialCheckController.php`
- **Perubahan**: Tambah step 3.5 (antara PO dan Penerimaan Gudang)
- **Dampak**: Progress tree menunjukkan "Sedang Dikirim oleh Supplier" jika PO berstatus InDelivery

### 5. Penerimaan Gudang — Step Status Fix
- **File**: `app/Http/Controllers/Admin/Ppic/PpicMaterialCheckController.php`
- **Perubahan**: Step 4 (Penerimaan Gudang) status jadi `pending` jika `qty_received = 0`
- **Dampak**: GR dengan qty diterima 0 tidak tampil sebagai "done"

### 6. InDelivery — Status PO Baru
- **Migration**: `2026_06_06_150000_add_delivery_fields_to_procurement_order.php`
- **Model**: `app/Models/ProcurementOrder.php` — fillable + casts + statusMap + allowed transitions
- **Controller**: `ProcurementOrderController@updateStatus` — allowed transitions (Draft→Sent→InDelivery→Partial/Received→Return/Cancelled)
- **Views**: Index (tab InDelivery), Show (info panel, tombol status, modal delivery)
- **Dampak**: PO bisa dikirim (Sent) lalu dalam perjalanan (InDelivery) sebelum diterima

### 7. InDelivery — Warehouse Pembelian
- **Controller**: `GudangBBController`, `GudangBKController` — filter + counts + statusMap + Tombol Terima
- **Views**: `gudang_bb/pembelian.blade.php`, `gudang_bk/pembelian.blade.php` — filter nav items
- **Views**: `gudang_bb/show_pembelian.blade.php` — statusMap + tombol Terima
- **Dampak**: Warehouse bisa melihat dan menerima barang dari PO InDelivery. Filter "Belum Diterima" = qty_received = 0 (semua status).

### 8. Penerimaan PO — Form Improvement
- **File**: `resources/views/pages/admin/warehouse/penerimaan_po/create.blade.php`
- **Perubahan**:
  - Label "Qty per Kemasan" → "Qty per Item"
  - Default value = `qty_sisa`
  - Hint "Sisa: ..."
  - Tombol "Detail Pesanan" + modal detail PO (tanggal kirim, no surat jalan, nama pengirim, lampiran, catatan)
  - Kategori Item auto-selected berdasarkan `dosage_form` dari `m_ingredient_master`

### 9. Kategori Item — EnumHelper
- **File**: `app/Helpers/EnumHelper.php` — fungsi `form_types()` sudah ada
- **File**: `app/Http/Controllers/Admin/Warehouse/GudangBBController.php` — hapus `ITEM_CATEGORIES`, ganti dengan `form_types()`
- **File**: `app/Http/Controllers/Admin/Warehouse/PenerimaanDariPoController.php` — ganti `GudangBBController::ITEM_CATEGORIES` dengan `form_types()`
- **Dampak**: Kategori Item INGREDIENT pakai data dari EnumHelper (`form_types()`)
- **Catatan**: Kategori PACKAGING tetap dari `GudangBKController::ITEM_CATEGORIES`

### 10. Kategori Item — Auto Selec from Ingredient Master
- **File**: `app/Models/ProcurementOrderItem.php` — tambah relasi `ingredientTechnical()` → `IngredientsTechnical`
- **File**: `app/Http/Controllers/Admin/Warehouse/PenerimaanDariPoController.php` — eager load `items.ingredientTechnical.ingredientMaster`
- **File**: `resources/views/pages/admin/warehouse/penerimaan_po/create.blade.php` — auto-select berdasarkan `dosage_form`
- **Rantai**: `item_id` → `m_ingredients_technical.id` → `ingredient_master_id` → `m_ingredient_master.id` → `dosage_form`
- **Dampak**: Saat buka penerimaan PO, kategori item otomatis terpilih sesuai `dosage_form` ingredient

---

### 11. Booking — Hapus Validasi Batas Atas
- **File**: `app/Http/Controllers/Admin/Ppic/PpicMaterialCheckController.php` — `bookingMulti()`
- **Perubahan**: Hapus validasi `$totalQty > qty_kebutuhan × 1.01`, booking sekarang hanya dibatasi stok tersedia
- **Dampak**: User bisa booking lebih dari kebutuhan (misal kebutuhan 277,5 gr tapi booking 300 gr) selama stok mencukupi
- **Catatan**: StockService::bookStock() tetap validasi individual batch (Release, qty_available mencukupi, belum expired)

---

## Masih Ada

### Material Check — Booking
- Booking modal menggunakan sistem cascade + Select2 untuk memilih batch stok
- Belum ada laporan error spesifik, tapi perlu dipastikan cascade berjalan dengan benar
- Perlu dicek: Select2 AJAX vs cascade non-AJAX, reset modal, validasi submit
