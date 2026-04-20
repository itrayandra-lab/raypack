# Dokumen Desain

## Fitur: PPIC Material Requirement Check (Cek Kebutuhan Bahan Baku)

---

## Ikhtisar

Fitur PPIC Material Requirement Check adalah modul dalam sistem ERP berbasis Laravel 11 yang memungkinkan tim PPIC (Production Planning and Inventory Control) untuk:

1. Memilih Purchase Order (PO) dengan kategori Finish Good
2. Menginput qty produksi dan overhead
3. Menghitung total produksi dan kebutuhan bahan baku secara otomatis berdasarkan formulasi produk
4. Membandingkan kebutuhan dengan stok gudang yang tersedia
5. Melakukan booking bahan baku yang mencukupi
6. Melihat riwayat sesi pengecekan

Fitur ini terintegrasi dengan modul yang sudah ada: `StockService` (booking & cancel booking), tabel `t_purchase_orders`, `t_formula`, `t_formula_detail`, `t_stock`, dan `t_stock_reserve`.

---

## Arsitektur

### Posisi dalam Struktur Laravel MVC

Fitur ini mengikuti pola MVC standar yang sudah digunakan di seluruh aplikasi:

```
routes/web.php
    └── admin/ppic/material-check/*
            └── PpicMaterialCheckController
                    ├── MaterialRequirementService  (logika bisnis)
                    ├── PpicMaterialCheck           (Model header sesi)
                    ├── PpicMaterialCheckDetail     (Model detail per bahan baku)
                    ├── PurchaseOrder / PurchaseOrderItem (Model existing)
                    ├── Formula / FormulaDetail     (Model existing)
                    ├── Stock                       (Model existing)
                    └── StockService                (Service existing)
```

### Alur Data Utama

```mermaid
sequenceDiagram
    actor PPIC
    participant Controller as PpicMaterialCheckController
    participant Service as MaterialRequirementService
    participant StockSvc as StockService
    participant DB as Database

    PPIC->>Controller: GET /ppic/material-check (daftar PO)
    Controller->>DB: Query t_purchase_orders (po_category=Finish Good)
    DB-->>Controller: Daftar PO
    Controller-->>PPIC: View: daftar PO

    PPIC->>Controller: GET /ppic/material-check/create?po_id=X
    Controller->>DB: Load PO + items + formula
    DB-->>Controller: Data PO
    Controller-->>PPIC: View: form input qty produksi

    PPIC->>Controller: POST /ppic/material-check (store)
    Controller->>Service: runCheck(po_item, qty_produksi, overhead)
    Service->>DB: Hitung total produksi
    Service->>DB: Ambil formula_detail
    Service->>DB: Hitung kebutuhan per bahan baku
    Service->>DB: Cek stok tersedia (t_stock)
    Service->>DB: Simpan t_ppic_material_check + detail
    Service-->>Controller: PpicMaterialCheck (dengan detail)
    Controller-->>PPIC: Redirect ke show (hasil cek)

    PPIC->>Controller: POST /ppic/material-check/{id}/booking
    Controller->>StockSvc: bookStock(stock, qty, ref, ket, userId)
    StockSvc->>DB: lockForUpdate + update t_stock + insert t_stock_reserve
    DB-->>StockSvc: StockReserve
    StockSvc-->>Controller: StockReserve
    Controller->>DB: Update stock_reserve_id di t_ppic_material_check_detail
    Controller-->>PPIC: Redirect ke show (status diperbarui)
```

---

## Komponen dan Antarmuka

### 1. Controller: `PpicMaterialCheckController`

**Namespace:** `App\Http\Controllers\Admin\Ppic`
**Path:** `app/Http/Controllers/Admin/Ppic/PpicMaterialCheckController.php`

| Method | HTTP | Route | Deskripsi |
|---|---|---|---|
| `index` | GET | `/admin/ppic/material-check` | Daftar PO Finish Good dengan filter & pagination |
| `create` | GET | `/admin/ppic/material-check/create` | Form input qty produksi (query param: `po_id`) |
| `store` | POST | `/admin/ppic/material-check` | Jalankan cek + simpan sesi ke DB |
| `show` | GET | `/admin/ppic/material-check/{check}` | Tampilkan hasil cek / detail sesi |
| `history` | GET | `/admin/ppic/material-check/history` | Daftar riwayat sesi cek |
| `booking` | POST | `/admin/ppic/material-check/{check}/booking` | Booking bahan baku dari sesi cek |
| `cancelBooking` | POST | `/admin/ppic/material-check/{check}/cancel-booking` | Batalkan booking dari sesi cek |

**Dependensi yang di-inject:**
- `MaterialRequirementService $service`
- `StockService $stockService`

### 2. Service: `MaterialRequirementService`

**Namespace:** `App\Services`
**Path:** `app/Services/MaterialRequirementService.php`

Service ini memisahkan logika bisnis dari controller. Semua kalkulasi dan query kompleks dilakukan di sini.

| Method | Signature | Deskripsi |
|---|---|---|
| `getFinishGoodPos` | `(Request $request): LengthAwarePaginator` | Query PO Finish Good dengan filter |
| `calculateTotalProduksi` | `(float $qty, float $netto, string $overheadType, float $overheadValue): float` | Hitung total produksi berdasarkan rumus |
| `fetchFormula` | `(int $formulaId): Formula` | Ambil formulasi beserta detail bahan baku |
| `calculateMaterialNeeds` | `(Collection $formulaDetails, float $totalProduksi): Collection` | Hitung kebutuhan setiap bahan baku |
| `checkStockAvailability` | `(Collection $materialNeeds): Collection` | Cek stok tersedia dan tentukan status CUKUP/KURANG |
| `runCheck` | `(PurchaseOrderItem $poItem, float $qtyProduksi, string $overheadType, float $overheadValue, int $userId): PpicMaterialCheck` | Orkestrasi seluruh proses cek dan simpan ke DB |

### 3. Models

#### `PpicMaterialCheck`
**Namespace:** `App\Models`
**Path:** `app/Models/PpicMaterialCheck.php`
**Tabel:** `t_ppic_material_check`

#### `PpicMaterialCheckDetail`
**Namespace:** `App\Models`
**Path:** `app/Models/PpicMaterialCheckDetail.php`
**Tabel:** `t_ppic_material_check_detail`

### 4. Views

| File View | Route | Deskripsi |
|---|---|---|
| `pages/admin/ppic/material_check/index.blade.php` | `index` | Daftar PO Finish Good |
| `pages/admin/ppic/material_check/create.blade.php` | `create` | Form input qty produksi & overhead |
| `pages/admin/ppic/material_check/show.blade.php` | `show` | Hasil cek + tombol booking |
| `pages/admin/ppic/material_check/history.blade.php` | `history` | Daftar riwayat sesi cek |

---

## Model Data

### Tabel Baru: `t_ppic_material_check`

```php
// Migration: create_t_ppic_material_check_table
Schema::create('t_ppic_material_check', function (Blueprint $table) {
    $table->id();
    $table->foreignId('po_id')->constrained('t_purchase_orders');
    $table->foreignId('po_item_id')->constrained('t_purchase_orders_items');
    $table->foreignId('formula_id')->constrained('t_formula');
    $table->decimal('qty_produksi', 15, 3);
    $table->decimal('netto_produk', 15, 3);
    $table->enum('overhead_type', ['Persentase', 'Nominal', 'None'])->default('None');
    $table->decimal('overhead_value', 10, 3)->default(0);
    $table->decimal('total_produksi', 15, 3);
    $table->foreignId('uom_id')->nullable()->constrained('m_uom');
    $table->text('notes')->nullable();
    $table->foreignId('created_by')->constrained('users');
    $table->timestamps();
});
```

### Tabel Baru: `t_ppic_material_check_detail`

```php
// Migration: create_t_ppic_material_check_detail_table
Schema::create('t_ppic_material_check_detail', function (Blueprint $table) {
    $table->id();
    $table->foreignId('check_id')->constrained('t_ppic_material_check')->cascadeOnDelete();
    $table->foreignId('ingredient_master_id')->constrained('m_ingredient_master');
    $table->foreignId('formula_detail_id')->constrained('t_formula_detail');
    $table->decimal('percentage', 8, 3);
    $table->decimal('qty_kebutuhan', 15, 3);
    $table->decimal('qty_tersedia', 15, 3)->default(0);
    $table->enum('status_ketersediaan', ['CUKUP', 'KURANG']);
    $table->decimal('selisih_kekurangan', 15, 3)->default(0);
    $table->foreignId('stock_reserve_id')->nullable()->constrained('t_stock_reserve');
    $table->timestamps();
});
```

### Model `PpicMaterialCheck`

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpicMaterialCheck extends Model
{
    protected $table = 't_ppic_material_check';

    protected $fillable = [
        'po_id', 'po_item_id', 'formula_id',
        'qty_produksi', 'netto_produk',
        'overhead_type', 'overhead_value', 'total_produksi',
        'uom_id', 'notes', 'created_by',
    ];

    protected $casts = [
        'qty_produksi'   => 'decimal:3',
        'netto_produk'   => 'decimal:3',
        'overhead_value' => 'decimal:3',
        'total_produksi' => 'decimal:3',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function poItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'po_item_id');
    }

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function details()
    {
        return $this->hasMany(PpicMaterialCheckDetail::class, 'check_id');
    }

    /**
     * Status booking sesi: 'Hanya Cek', 'Ada Booking Aktif', 'Selesai'
     */
    public function getBookingStatusAttribute(): string
    {
        $details = $this->details;
        $withReserve = $details->whereNotNull('stock_reserve_id');

        if ($withReserve->isEmpty()) {
            return 'Hanya Cek';
        }

        $pendingExists = $withReserve->contains(function ($d) {
            return optional($d->stockReserve)->status === 'Pending';
        });

        return $pendingExists ? 'Ada Booking Aktif' : 'Selesai';
    }
}
```

### Model `PpicMaterialCheckDetail`

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpicMaterialCheckDetail extends Model
{
    protected $table = 't_ppic_material_check_detail';

    protected $fillable = [
        'check_id', 'ingredient_master_id', 'formula_detail_id',
        'percentage', 'qty_kebutuhan', 'qty_tersedia',
        'status_ketersediaan', 'selisih_kekurangan', 'stock_reserve_id',
    ];

    protected $casts = [
        'percentage'         => 'decimal:3',
        'qty_kebutuhan'      => 'decimal:3',
        'qty_tersedia'       => 'decimal:3',
        'selisih_kekurangan' => 'decimal:3',
    ];

    public function check()
    {
        return $this->belongsTo(PpicMaterialCheck::class, 'check_id');
    }

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function formulaDetail()
    {
        return $this->belongsTo(FormulaDetail::class, 'formula_detail_id');
    }

    public function stockReserve()
    {
        return $this->belongsTo(StockReserve::class, 'stock_reserve_id');
    }
}
```

### Relasi Antar Tabel (Diagram ER)

```mermaid
erDiagram
    t_purchase_orders ||--o{ t_purchase_orders_items : "has"
    t_purchase_orders_items }o--|| t_formula : "references"
    t_formula ||--o{ t_formula_detail : "has"
    t_formula_detail }o--|| m_ingredient_master : "references"

    t_ppic_material_check }o--|| t_purchase_orders : "po_id"
    t_ppic_material_check }o--|| t_purchase_orders_items : "po_item_id"
    t_ppic_material_check }o--|| t_formula : "formula_id"
    t_ppic_material_check ||--o{ t_ppic_material_check_detail : "has"

    t_ppic_material_check_detail }o--|| m_ingredient_master : "ingredient_master_id"
    t_ppic_material_check_detail }o--|| t_formula_detail : "formula_detail_id"
    t_ppic_material_check_detail }o--o| t_stock_reserve : "stock_reserve_id"

    t_stock_reserve }o--|| t_stock : "stock_id"
    t_stock }o--|| m_ingredient_master : "item_id (via IngredientsTechnical)"
```

### Tabel Existing yang Digunakan

| Tabel | Model | Kolom Relevan |
|---|---|---|
| `t_purchase_orders` | `PurchaseOrder` | `id`, `po_number`, `po_category`, `customer_id`, `po_date`, `status_order_id` |
| `t_purchase_orders_items` | `PurchaseOrderItem` | `id`, `purchase_orders_id`, `product_id`, `qty`, `netto`, `formula_id`, `uom_id` |
| `t_formula` | `Formula` | `id`, `formula_no`, `product_name`, `netto`, `unit`, `total_percentage`, `status` |
| `t_formula_detail` | `FormulaDetail` | `id`, `formula_id`, `ingredient_master_id`, `percentage`, `quantity_weighted` |
| `t_stock` | `Stock` | `id`, `item_id`, `qty_available`, `qty_reserved`, `qty_total`, `status_qc`, `expiry_date` |
| `t_stock_reserve` | `StockReserve` | `id`, `stock_id`, `qty_number`, `requester_id`, `status`, `reference_no`, `keterangan` |

---

## Penanganan Error

### Validasi Input (Controller/Request)

| Kondisi | Pesan Error | Tindakan |
|---|---|---|
| `qty_produksi <= 0` | "Qty produksi harus lebih dari 0." | Tolak, kembalikan ke form |
| `qty_produksi > qty PO` | "Qty produksi melebihi qty PO ([qty] unit). Apakah Anda yakin?" | Tampilkan konfirmasi JS |
| `overhead_type = Persentase` dan nilai di luar 0–100 | "Nilai overhead persentase harus antara 0 dan 100." | Tolak, kembalikan ke form |
| `overhead_type = Nominal` dan nilai negatif | "Nilai overhead nominal tidak boleh negatif." | Tolak, kembalikan ke form |
| PO item tidak memiliki `formula_id` | "Produk ini belum memiliki formulasi. Hubungi tim R&D." | Tampilkan warning, cegah lanjut |
| Formula berstatus bukan `release` | "Formulasi produk ini belum berstatus Release." | Tampilkan warning, cegah lanjut |
| Total persentase formulasi ≠ 100% | "Total persentase formulasi adalah [total]%, bukan 100%. Hasil mungkin tidak akurat." | Tampilkan warning, izinkan lanjut |

### Validasi Booking (Service/StockService)

| Kondisi | Pesan Error | Sumber |
|---|---|---|
| `qty_booking > qty_available` | "Stok tidak mencukupi untuk dibooking. Tersedia: [qty]." | `StockService::bookStock()` |
| Batch sudah kadaluwarsa | "Stok tidak dapat dibooking karena sudah kadaluwarsa." | `StockService::bookStock()` |
| Status QC bukan `Release` | "Stok tidak dapat dibooking karena status QC: [status]." | `StockService::bookStock()` |
| Booking sudah `Consumed` saat cancel | "Booking tidak dapat dibatalkan karena stok sudah dikeluarkan (status: Consumed)." | `StockService::cancelBooking()` |

### Penanganan Exception di Controller

Semua operasi booking dan cancel booking dibungkus dalam `try-catch`. Jika terjadi exception dari `StockService`, controller mengembalikan redirect dengan pesan error yang informatif menggunakan `session()->flash('error', ...)`.

### Konsistensi Data (Transaksi Database)

Operasi `runCheck()` di `MaterialRequirementService` menggunakan `DB::transaction()` untuk memastikan:
- Record `t_ppic_material_check` dan semua `t_ppic_material_check_detail` tersimpan atomik.
- Jika salah satu detail gagal disimpan, seluruh sesi cek di-rollback.

Operasi booking menggunakan `DB::transaction()` yang sudah ada di `StockService::bookStock()` dengan `lockForUpdate` untuk mencegah race condition.

---

## Strategi Pengujian

### Pendekatan Dual Testing

Fitur ini menggunakan dua pendekatan pengujian yang saling melengkapi:

1. **Unit Test / Example-Based Test** — untuk skenario spesifik, edge case, dan validasi input
2. **Property-Based Test (PBT)** — untuk memverifikasi properti universal yang harus berlaku di semua input

Library PBT yang digunakan: **[Eris](https://github.com/giorgiosironi/eris)** (PHP property-based testing library untuk PHPUnit).

Setiap property test dikonfigurasi untuk berjalan minimum **100 iterasi**.

### Unit Test (PHPUnit)

**`MaterialRequirementServiceTest`**
- Test `calculateTotalProduksi()` dengan contoh konkret: overhead 0, overhead persentase, overhead nominal
- Test `checkStockAvailability()` dengan stok cukup, stok kurang, stok = 0
- Test validasi formula tidak release → exception
- Test validasi formula_id null → exception

**`PpicMaterialCheckControllerTest`**
- Test akses halaman tanpa login → redirect ke login
- Test akses halaman dengan role non-PPIC → 403
- Test `store` dengan input valid → redirect ke show
- Test `store` dengan qty = 0 → validation error
- Test `booking` dengan stok cukup → sukses
- Test `cancelBooking` dengan status Consumed → error

### Property-Based Test (Eris)

Setiap property test diberi tag komentar dengan format:
`// Feature: ppic-material-requirement, Property {N}: {deskripsi singkat}`

Detail property test dijelaskan di bagian **Correctness Properties** di bawah.

### Integration Test

- Test end-to-end alur: pilih PO → input qty → cek → booking → cancel booking
- Verifikasi invariant stok setelah booking dan cancel menggunakan database assertions
- Test concurrent booking dengan dua request simultan (menggunakan database transactions)

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Filter PO Finish Good

*For any* koleksi PO dengan berbagai kategori, fungsi `getFinishGoodPos()` hanya boleh mengembalikan PO yang memiliki `po_category` = Finish Good — tidak ada PO dengan kategori lain yang boleh muncul dalam hasil.

**Validates: Requirements 1.1**

---

### Property 2: Filter Pencarian PO Konsisten

*For any* koleksi PO dan parameter filter (nomor PO, nama customer, nama produk, rentang tanggal), semua PO yang dikembalikan harus memenuhi semua kriteria filter yang diberikan — tidak ada PO yang lolos filter tanpa memenuhi kriteria.

**Validates: Requirements 1.4**

---

### Property 3: Validasi Qty Produksi Non-Positif

*For any* nilai qty produksi yang kurang dari atau sama dengan 0 (termasuk bilangan negatif, nol, dan desimal negatif), sistem harus selalu menolak input tersebut dengan validation error — tidak ada nilai non-positif yang boleh lolos validasi.

**Validates: Requirements 2.3, 2.4**

---

### Property 4: Validasi Overhead Persentase di Luar Rentang

*For any* nilai overhead persentase yang berada di luar rentang [0, 100], sistem harus selalu menolak input tersebut. Sebaliknya, *for any* nilai dalam rentang [0, 100], sistem harus selalu menerimanya.

**Validates: Requirements 2.6, 2.8**

---

### Property 5: Kalkulasi Total Produksi Tanpa Overhead

*For any* nilai qty_produksi > 0 dan netto_produk > 0, ketika overhead = 0 atau tidak diisi, maka `Total_Produksi = qty_produksi × netto_produk` harus selalu berlaku persis.

**Validates: Requirements 3.1, 3.4**

---

### Property 6: Overhead Tidak Pernah Mengurangi Total Produksi

*For any* nilai qty_produksi > 0, netto_produk > 0, dan overhead_value >= 0 (baik persentase maupun nominal), `Total_Produksi` dengan overhead harus selalu >= `qty_produksi × netto_produk`. Overhead tidak boleh mengurangi total produksi.

**Validates: Requirements 3.2, 3.3**

---

### Property 7: Kesetaraan Overhead Persentase dan Nominal

*For any* qty_produksi > 0, netto_produk > 0, dan overhead_persen p >= 0, hasil `calculateTotalProduksi` dengan overhead persentase p harus sama dengan hasil dengan overhead nominal `(qty_produksi × netto_produk × p / 100)`.

**Validates: Requirements 3.2, 3.3**

---

### Property 8: Kalkulasi Kebutuhan Bahan Baku per Item

*For any* daftar `FormulaDetail` dengan percentage acak dan nilai `total_produksi` acak > 0, setiap `qty_kebutuhan` yang dihitung harus sama persis dengan `(percentage / 100) × total_produksi`.

**Validates: Requirements 5.1, 5.2**

---

### Property 9: Invariant Total Kebutuhan = Total Produksi

*For any* formulasi dengan `total_percentage = 100%` dan nilai `total_produksi` acak, jumlah seluruh `qty_kebutuhan` semua bahan baku harus sama dengan `total_produksi` (dalam toleransi pembulatan desimal).

**Validates: Requirements 5.4**

---

### Property 10: Status Ketersediaan dan Selisih Konsisten

*For any* pasangan nilai `qty_kebutuhan` dan `qty_tersedia`, status ketersediaan dan selisih kekurangan harus selalu konsisten: jika `qty_tersedia >= qty_kebutuhan` maka status = `CUKUP` dan `selisih_kekurangan = 0`; jika `qty_tersedia < qty_kebutuhan` maka status = `KURANG` dan `selisih_kekurangan = qty_kebutuhan - qty_tersedia > 0`.

**Validates: Requirements 6.3, 6.4**

---

### Property 11: Invariant Stok dan Round-Trip Booking-Cancel

*For any* record stok dengan `qty_available = a`, `qty_reserved = r`, `qty_total = t` (di mana `a + r = t` dan `a >= 0`), dan qty booking `q` (di mana `0 < q <= a`):
- Setelah booking: `qty_available = a - q`, `qty_reserved = r + q`, dan `qty_available + qty_reserved = t` (invariant terjaga)
- Setelah cancel booking tersebut: `qty_available = a`, `qty_reserved = r` (state kembali ke semula persis)

**Validates: Requirements 7.4, 7.5, 8.2, 8.3, 10.1, 10.2, 10.3**

---

### Property 12: Otorisasi Akses Berdasarkan Role

*For any* pengguna dengan role selain PPIC dan Admin, setiap request ke endpoint fitur PPIC Material Requirement Check harus selalu menghasilkan response 403 Forbidden — tidak ada pengguna tanpa role yang tepat yang boleh mengakses fitur ini.

**Validates: Requirements 11.1, 11.5**

---

### Property 13: Isolasi Data Riwayat Sesi per Pengguna PPIC

*For any* pengguna dengan role PPIC, query riwayat sesi cek hanya boleh mengembalikan sesi yang dibuat oleh pengguna tersebut (`created_by = user_id`) — tidak ada sesi milik pengguna PPIC lain yang boleh muncul.

**Validates: Requirements 11.4**

---

## Entri Menu Sidebar

Menu PPIC ditambahkan ke `resources/views/widget/admin/sidebar.blade.php` menggunakan permission `ppic.material-check.view`:

```blade
<!-- PPIC -->
@if(auth()->user()->can('ppic.material-check.view'))
<li class="has_sub">
    <a href="javascript:void(0);"
        class="waves-effect {{ isActive($page, ['PPIC - Cek Kebutuhan Bahan Baku', 'PPIC - Riwayat Cek']) }}">
        <i class="fa fa-tasks"></i> <span>PPIC</span>
        <span class="pull-right"><i class="mdi mdi-plus"></i></span>
    </a>
    <ul class="list-unstyled">
        <li>
            <a class="{{ isActive($page, 'PPIC - Cek Kebutuhan Bahan Baku') }}"
               href="{{ route('ppic.material-check.index') }}">
                <i class="mdi mdi-circle-small"></i> Cek Kebutuhan Bahan Baku
            </a>
        </li>
        <li>
            <a class="{{ isActive($page, 'PPIC - Riwayat Cek') }}"
               href="{{ route('ppic.material-check.history') }}">
                <i class="mdi mdi-circle-small"></i> Riwayat Cek
            </a>
        </li>
    </ul>
</li>
@endif
```

## Definisi Route

Route didaftarkan di `routes/web.php` dalam group middleware `auth` dan prefix `admin`:

```php
// routes/web.php — dalam group admin
Route::prefix('ppic')->name('ppic.')->middleware(['auth'])->group(function () {
    Route::prefix('material-check')->name('material-check.')->group(function () {
        Route::get('/', [PpicMaterialCheckController::class, 'index'])->name('index');
        Route::get('/history', [PpicMaterialCheckController::class, 'history'])->name('history');
        Route::get('/create', [PpicMaterialCheckController::class, 'create'])->name('create');
        Route::post('/', [PpicMaterialCheckController::class, 'store'])->name('store');
        Route::get('/{check}', [PpicMaterialCheckController::class, 'show'])->name('show');
        Route::post('/{check}/booking', [PpicMaterialCheckController::class, 'booking'])->name('booking');
        Route::post('/{check}/cancel-booking', [PpicMaterialCheckController::class, 'cancelBooking'])->name('cancel-booking');
    });
});
```

## Permissions yang Diperlukan

Permission baru yang perlu didaftarkan di sistem Spatie Permission:

| Permission | Deskripsi | Role |
|---|---|---|
| `ppic.material-check.view` | Lihat daftar PO dan riwayat sesi cek | PPIC, Admin |
| `ppic.material-check.create` | Jalankan proses cek kebutuhan bahan baku | PPIC |
| `ppic.material-check.booking` | Booking bahan baku dari sesi cek | PPIC |
| `ppic.material-check.cancel-booking` | Batalkan booking dari sesi cek | PPIC, Admin |
| `ppic.material-check.view-all` | Lihat semua riwayat sesi cek (semua pengguna) | Admin |
