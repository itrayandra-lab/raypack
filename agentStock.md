# AGENT STOCK — ERP System Knowledge Base

## DAFTAR ISI
1. [Arsitektur Database & Table Relations](#1-arsitektur-database--table-relations)
2. [Alur Purchasing (PR → PO)](#2-alur-purchasing)
3. [Alur Warehouse — Penerimaan Barang](#3-alur-warehouse--penerimaan-barang)
4. [Alur Warehouse — Gudang Bahan Baku (BB)](#4-alur-warehouse--gudang-bahan-baku-bb)
5. [Alur Warehouse — Gudang Bahan Pengemas (BK)](#5-alur-warehouse--gudang-bahan-pengemas-bk)
6. [Alur Warehouse — Gudang Produk Jadi (PJ)](#6-alur-warehouse--gudang-produk-jadi-pj)
7. [Alur Quality Control (QC)](#7-alur-quality-control-qc)
8. [Alur Retur Barang](#8-alur-retur-barang)
9. [Alur PPIC — Material Check](#9-alur-ppic--material-check)
10. [Alur PPIC — Produksi](#10-alur-ppic--produksi)
11. [Alur PPIC — Formula Revision](#11-alur-ppic--formula-revision)
12. [Rumus & Perhitungan Stock](#12-rumus--perhitungan-stock)
13. [Ringkasan Mutasi Stock](#13-ringkasan-mutasi-stock)
14. [Permissions / Hak Akses](#14-permissions--hak-akses)
15. [Endpoint Routes Lengkap](#15-endpoint-routes-lengkap)

---

## 1. ARSITEKTUR DATABASE & TABLE RELATIONS

### 1.1 Master / Referensi

```
m_ingredient_master           ← master bahan baku (nama, CAS, fungsi)
  ├── m_ingredients_technical ← technical spec per supplier (ingredient_code, supplier_id, ingredient_master_id)
  │     └── t_stock           ← stok disimpan di item_type='IngredientsTechnical', item_id = m_ingredients_technical.id
  ├── t_formula_detail        ← BOM line items (ingredient_master_id, percentage)
  └── t_ppic_material_check_detail ← pengecekan bahan (ingredient_master_id)

m_packaging_type              ← master kemasan (package_name, material, netto, uom_id)
  └── t_stock                 ← stok disimpan di item_type='PackagingType', item_id = m_packaging_type.id

m_supplier                    ← supplier / vendor
  ├── t_purchase_request_item ← supplier_id
  ├── t_procurement_order     ← supplier_id
  ├── t_stock                 ← supplier_id
  └── m_ingredients_technical ← supplier_id

m_uom                         ← satuan (kg, gr, L, ml, pcs, box, ...)
  ├── t_procurement_order_item
  ├── t_purchase_request_item
  ├── t_stock
  ├── t_formula
  └── t_production

m_warehouse                   ← gudang (wh_name, code_wh, type, location)
  └── t_stock
```

### 1.2 Transaksi — Purchasing

```
t_purchase_request                     ← PR header (request_number, requester_id, request_date, note)
  └── t_purchase_request_item          ← PR items (item_type, item_name, quantity, item_status, supplier_id, uom_id)
        └── t_procurement_order_item   ← PO items referencing PR items via purchase_request_item_id

t_procurement_order                    ← PO header (po_number, supplier_id, subtotal, grand_total, discount, tax, status)
  ├── t_procurement_order_item         ← PO items (item_type, item_id, quantity, qty_received, pricing)
  ├── t_goods_receipts                 ← penerimaan barang (receipt_number, delivery_note, attachment)
  │     └── t_goods_receipt_items      ← items diterima per batch (batch_number, qty, coa_file)
  └── t_retur_barang                   ← retur ke supplier (nomor_retur, procurement_order_id, alasan)
        └── t_retur_barang_item        ← retur items (procurement_order_item_id, stock_id, qty_retur, alasan_item)
```

### 1.3 Transaksi — Stock & Warehouse

```
t_stock                               ← CENTRAL stock table (batchnumber, item_type, item_id, supplier_id, warehouse_id,
  |                                       warehouses_category, uom_id, original_uom_id, converted_uom_id,
  |                                       original_qty, converted_qty, date_in, expiry_date,
  |                                       qty_total, qty_available, qty_reserved, status_qc, po_reference)
  ├── t_stock_movement                 ← riwayat mutasi (movement_type: Masuk/Keluar/Sampling/Reject, qty_change)
  ├── t_stock_reserve                  ← booking PPIC (qty_number, status: Pending/Consumed/Cancelled, reference_no)
  └── t_stock_coa                      ← Certificate of Analysis (expired_date, file_path)
```

### 1.4 Transaksi — PPIC & Production

```
t_purchase_orders                     ← Finish Good PO (po_number, customer_id, status, po_category = 'Finish Good')
  └── t_purchase_orders_items         ← FG PO items (product_id, formula_id, netto, qty)
        └── t_ppic_material_check     ← cek bahan (qty_produksi, netto_produk, overhead_type/value, total_produksi)
              ├── t_ppic_material_check_detail ← detail bahan (ingredient_master_id, percentage, qty_kebutuhan,
              │                                          status_ketersediaan: CUKUP/KURANG, stock_reserve_id, pr_item_id)
              ├── t_production         ← produksi header (production_no, check_id, product_id, formula_id, netto, qty_po)
              │     └── t_production_items ← batch produksi (batch_no, qty, qty_produced, status, machine_id)
              └── t_ppic_formula_revision ← revisi formula (formula_id, alasan, status: pending/in_progress/selesai/ditolak)
                    └── t_ppic_formula_revision_item ← item revisi (type: replace/add, old/new ingredient)

t_formula                             ← formula / BOM (formula_no, netto, unit, total_percentage, status: draft/checking/release)
  ├── t_formula_detail                ← BOM lines (ingredient_master_id, supplier_id, percentage, quantity_weighted)
  ├── t_formula_specification         ← spesifikasi (color, odor, pH, viscosity, density, ...)
  └── t_formula_procedure             ← prosedur (phase, step_no, description)

t_stock (Gudang Produk Jadi)          ← FG stock: warehouses_category='Gudang Produk Jadi', item_type='PackagingType'
```

---

## 2. ALUR PURCHASING

### 2.1 Purchase Request (PR)

```
[USER] Membuat PR
  → POST /portal/purchase-requests (store)
  → Status item: 'Pending'
  
[APPROVER] Review item (single atau batch)
  → POST /portal/purchase-requests/{pr}/review-items  (batch)
  → POST /portal/purchase-requests/review-item/{item}  (single)
  → Item status diubah ke: Approved / Partial / Rejected / Hold
  → Field: qty_approved, approval_note, approved_by, approved_at
  
[PURCHASING] Membuat PO dari PR items yang Approved/Partial
  → GET /portal/procurement-orders/search-pr-items
  → Hanya menampilkan PR items dengan status Approved/Partial
  → Yang sudah ada di PO non-Cancelled tidak muncul
```

**Endpoint PR:**
- `GET /portal/purchase-requests` — index (DataTable server-side)
- `GET /portal/purchase-requests/create` — form create
- `POST /portal/purchase-requests` — store
- `GET /portal/purchase-requests/{pr}/edit` — form edit
- `PUT /portal/purchase-requests/{pr}` — update (hapus semua item lama, bikin baru)
- `DELETE /portal/purchase-requests/{pr}` — hapus
- `GET /portal/purchase-requests/status-counts` — counts per status
- `GET /portal/purchase-requests/search-items` — cari IngredientsTechnical/PackagingType
- `GET /portal/purchase-requests/{pr}/items-detail` — partial view items
- `PUT /portal/purchase-requests/item/{item}` — update single item
- `DELETE /portal/purchase-requests/item/{item}` — hapus single item

**Filter index PR (DataTable):**
- `status` (item_status: Pending/Approved/Partial/Rejected/Hold/all)
- Search: item_name, note, request_number, requester, item_type, status, required_date, "X hari", "terlambat", "hari ini"
- Scope: user hanya lihat PR sendiri (kecuali permission `view all purchase requests`)

**Nomor PR:** `PR/YYYY/MM/XXXX`

### 2.2 Procurement Order (PO)

```
[PURCHASING] Membuat PO
  → POST /portal/procurement-orders (store)
  → Pilih items dari PR (searchPrItems) atau master data (searchMasterItems)
  → Input pricing: converter_id, currency_code, kurs, price_foreign, price_idr, discount_percent
  → Kalkulasi otomatis: idr_result, total_price
  → Header: po_number (auto), supplier_id, is_ppn, discount, grand_total
  → Status: 'Draft'

[PURCHASING] Kirim ke Supplier
  → PATCH /portal/procurement-orders/{po}/status {status: 'Sent'}
  → Status machine: Draft → Sent

[WAREHOUSE] Terima Barang (partial/full)
  → Lihat alur §3 Penerimaan Barang
  → PO status jadi 'Partial' atau 'Received'

[PURCHASING] Update info pengiriman
  → POST /portal/procurement-orders/{po}/delivery
  → Field: received_date, delivery_note, sender_name, delivery_attachment, delivery_notes

[PURCHASING] Retur
  → Lihat alur §8 Retur Barang
  → PO status bisa jadi 'Return'

[PURCHASING] Batalkan PO
  → PATCH /portal/procurement-orders/{po}/status {status: 'Cancelled'}
  → Hanya jika Draft/Sent/Partial

**State Machine Status PO:**
```
Draft ──→ Sent ──→ Partial ──→ Received ──→ Return
  │         │         │            │
  └──→ Cancelled ←────┴────────────┘
```

**Endpoint PO:**
- `GET /portal/procurement-orders` — index (DataTable server-side)
- `GET /portal/procurement-orders/create` — form create
- `POST /portal/procurement-orders` — store (transaction)
- `GET /portal/procurement-orders/{po}/edit` — form edit (hanya Draft)
- `PUT /portal/procurement-orders/{po}` — update (hapus semua item lama, bikin baru)
- `DELETE /portal/procurement-orders/{po}` — hapus (hanya Draft)
- `GET /portal/procurement-orders/{po}` — show detail
- `PATCH /portal/procurement-orders/{po}/status` — update status
- `POST /portal/procurement-orders/{po}/delivery` — update delivery info
- `GET /portal/procurement-orders/{po}/pdf` — PDF
- `GET /portal/procurement-orders/search-pr-items` — cari PR items Approved/Partial
- `GET /portal/procurement-orders/search-master-items` — cari IngredientsTechnical/PackagingType
- `GET /portal/procurement-orders/get-rate` — kurs converter
- `GET /portal/procurement-orders/converters` — daftar converter

**Filter index PO:**
- `status_filter`: Draft/Sent/Partial/Received/Return/Cancelled/all
- `supplier_id`: dropdown select (Select2)
- `date_from` / `date_to`: range tanggal PO
- Search DataTable: nomor PO, supplier, dll.

**Nomor PO:** `{KODE_PERUSAHAAN}/PO/{COMPANY_CODE}/{BULAN}/{TAHUN}`

### 2.3 Perhitungan Harga PO Item

```php
// ProcurementOrderItem::calcTotals()
idr_result  = (kurs × price_foreign) + price_idr
total_price = idr_result × quantity × (1 - discount_percent / 100)
```

### 2.4 Perhitungan Grand Total PO

```php
// ProcurementOrder::recalculateTotals()
subtotal        = SUM(all items.total_price)
discount_amount = (discount_mode === 'percentage') ? subtotal × discount_percentage / 100
                : (discount_mode === 'nominal')    ? discount_amount_nominal : 0
after_discount  = subtotal - discount_amount
tax_amount      = is_ppn ? after_discount × tax_rate / 100 : 0
grand_total     = after_discount + tax_amount
```

---

## 3. ALUR WAREHOUSE — PENERIMAAN BARANG

### 3.1 Penerimaan dari PO

```
[WAREHOUSE] Menerima barang dari PO
  → GET /portal/warehouse/penerimaan-po/create   (form)
  → POST /portal/warehouse/penerimaan-po          (store)

Proses store:
  1. Buat GoodsReceipt (t_goods_receipts)
  2. Loop setiap item PO dengan qty diterima > 0:
     a. StockService::receiveStock() — bikin stock batch baru
        - item_type = 'IngredientsTechnical' (untuk INGREDIENT)
        - item_type = 'PackagingType' (untuk PACKAGING)
        - Resolve: IngredientMaster → cari IngredientsTechnical pertama
        - Prefix batch: 'BB' untuk INGREDIENT, 'BK' untuk PACKAGING
        - qty_total = converted_qty, qty_available = 0, status_qc = 'Check QC'
        - Batch code: BBMMYY-NNNA, BKMMYY-NNNA, dll.
     b. Buat GoodsReceiptItem (batch_number, qty, coa_file, expired_date)
     c. Increment ProcurementOrderItem.qty_received += qty_diterima
  3. Update PO status:
     - Semua item qty_received >= quantity → 'Received'
     - Sebagian → 'Partial'
```

**UOM Conversion saat receive:**
- kg → gram (×1000)
- L → ml (×1000)
- gr/ml/pcs/box/dll → ×1 (no conversion)

### 3.2 Penerimaan Manual (Non-PO) — Gudang BB

```
[WAREHOUSE] Menerima manual untuk Gudang Bahan Baku
  → GET /portal/warehouse/raw-material/create (form)
  → POST /portal/warehouse/raw-material (store)
  → StockService::receiveStock(prefix='BB', item_type='IngredientsTechnical', warehouses_category='Gudang Bahan Baku')
```

### 3.3 Penerimaan Manual (Non-PO) — Gudang BK

```
[WAREHOUSE] Menerima manual untuk Gudang Bahan Pengemas
  → GET /portal/warehouse/packaging/create (form)
  → POST /portal/warehouse/packaging (store)
  → StockService::receiveStock(prefix='BK', item_type='PackagingType', warehouses_category='Gudang Bahan Pengemas')
```

### 3.4 Stok Awal

```
[ADMIN] Input stok awal
  → GET /portal/warehouse/initial-stock/create (form)
  → POST /portal/warehouse/initial-stock (store)
  → Hanya Role_Admin
  → Jika status_qc='Release' → qty_available = qty_total
  → Jika status_qc='Check QC' → qty_available = 0
  → StockMovement: 'Stok Awal'
```

---

## 4. ALUR WAREHOUSE — GUDANG BAHAN BAKU (BB)

**Route prefix:** `/portal/warehouse/raw-material`
**Controller:** `GudangBBController`
**Warehouse category:** `'Gudang Bahan Baku'`
**Item type:** `IngredientsTechnical`

### 4.1 Endpoint & Fungsi

| Route | Method | Fungsi | Permission |
|-------|--------|--------|------------|
| `/` | GET | **index** — daftar stok (DataTable) | wh-ing.stock.view |
| `/create` | GET | form terima manual | wh-ing.stock.create |
| `/` | POST | store terima manual | wh-ing.stock.create |
| `/{stock}` | GET | show detail + movements + reserves | wh-ing.stock.view |
| `/{stock}/edit` | GET | form edit | wh-ing.stock.edit |
| `/{stock}` | PUT | update (metadata only, qty NOT changed) | wh-ing.stock.edit |
| `/{stock}` | DELETE | soft delete | wh-ing.stock.delete |
| `/pembelian` | GET | **pembelian** — daftar PO + receive button | wh-ing.purchase.view |
| `/pembelian/{itemId}` | GET | show pembelian item detail | wh-ing.purchase.view |
| `/pengeluaran` | GET | **pengeluaran** — history stock keluar | wh-ing.stock.release |
| `/pengeluaran/create` | GET | form pengeluaran | wh-ing.stock.release |
| `/pengeluaran` | POST | store pengeluaran | wh-ing.stock.release |
| `/keluar` | POST | **prosesKeluar** — eksekusi pengeluaran | wh-ing.stock.release |
| `/cancel-booking/{id}` | POST | cancel booking | wh-ing.booking.cancel |
| `/api/suppliers-by-ingredient` | GET | API supplier by ingredient | — |
| `/api/reserves-by-stock` | GET | API pending reserves by stock | — |

### 4.2 Filter Index Stok BB

- `status_qc`: Release / Check QC / Tolak / Karantina / all
- `supplier_id`: dropdown
- `source`: po / manual / all
- `date_from` / `date_to`: range date_in
- `stock_condition`: habis (qty_available <= 0) / ready (qty_available > 0) / reserved (qty_reserved > 0)
- `search`: batch_number, item name, supplier

### 4.3 Filter Pembelian BB

- `view_mode`: per-po (default) atau per-items
- `status_filter`: Sent / Partial / Received / Return / all
- `supplier_id`: supplier filter
- `date_from` / `date_to`: range
- `search`: nomor PO atau item name

### 4.4 Pengeluaran (Stock Out) — BB

Ada 2 mode:

**Mode 1 — Reserve (dari booking PPIC):**
```
prosesKeluar() dengan reserve_id:
  → StockService::releaseStock()
  → qty_total    -= qty_keluar
  → qty_reserved -= reserve.qty_number
  → Jika partial (qty_keluar < booking):
      qty_available += sisa
  → Jika kelebihan (qty_keluar > booking):
      qty_available -= excess
  → StockMovement: 'Keluar' (-qty)
  → Reserve status: 'Consumed'
```

**Mode 2 — Direct (tanpa booking):**
```
prosesKeluar() dengan stock_id:
  → StockService::directRelease()
  → qty_available -= qty_keluar
  → qty_total     -= qty_keluar
  → StockMovement: 'Keluar' (-qty)
```

---

## 5. ALUR WAREHOUSE — GUDANG BAHAN PENGEMAS (BK)

**Route prefix:** `/portal/warehouse/packaging`
**Controller:** `GudangBKController`
**Warehouse category:** `'Gudang Bahan Pengemas'`
**Item type:** `PackagingType`

Struktur endpoint dan logika identik dengan GudangBB, hanya berbeda:
- Prefix batch: `BK`
- Item type: `PackagingType`
- Permission: wh-bk.*
- Filter pembelian: `item_type = 'PACKAGING'`

---

## 6. ALUR WAREHOUSE — GUDANG PRODUK JADI (PJ)

**Route prefix:** `/portal/warehouse/finish-good`
**Controller:** `GudangPJController`
**Warehouse category:** `'Gudang Produk Jadi'`
**Item type:** `PackagingType` (untuk lookup nama produk)

### 6.1 Endpoint

| Route | Method | Fungsi |
|-------|--------|--------|
| `/` | GET | daftar stok FG |
| `/create` | GET | form terima FG |
| `/` | POST | store terima FG |
| `/{stock}` | GET | show detail |
| `/{stock}/edit` | GET | form edit |
| `/{stock}` | PUT | update (termasuk qty_total) |
| `/{stock}` | DELETE | hard delete (cascade movements, reserves, COA) |
| `/pengeluaran` | GET | daftar booking + stok available |
| `/keluar` | POST | proses keluar (reserve atau direct) |

### 6.2 Store FG — Berbeda dengan BB/BK

```php
// GudangPJController::store()
// Tidak pakai StockService::receiveStock()
// Batch number diinput manual oleh user
Stock::create([
  'batch_number'        => $request->batch_number,   // MANUAL input
  'warehouses_category' => 'Gudang Produk Jadi',
  'qty_total'           => $qty,
  'qty_available'       => 0,
  'qty_reserved'        => 0,
  'status_qc'           => 'Check QC',
]);
StockMovement::create([ 'movement_type' => 'Masuk', 'qty_change' => +$qty ]);
```

### 6.3 Filter Index FG

- `status_qc`: filter
- `date_from` / `date_to`: range
- `search`: batch_number, item name, supplier

---

## 7. ALUR QUALITY CONTROL (QC)

**Route prefix:** `/portal/warehouse/qc`
**Controller:** `QcController`
**Service:** `StockService::processSampling()`, `StockService::updateQcStatus()`

### 7.1 Endpoint

| Route | Method | Fungsi | Permission |
|-------|--------|--------|------------|
| `/antrian` | GET | **antrian** — daftar stock status_qc IN ('Check QC', 'Karantina') | qc.view |
| `/proses/{stock}` | GET | **proses** — form QC untuk satu batch | qc.process |
| `/update/{stock}` | POST | **update** — simpan hasil QC | qc.process |
| `/riwayat` | GET | **riwayat** — history QC (Release/Tolak) | qc.view |

### 7.2 Alur QC

```
Stock masuk (status_qc = 'Check QC', qty_available = 0)
       │
       ▼
Antrian QC — lihat semua dengan status Check QC / Karantina
       │
       ▼
Proses QC per batch:
  1. [Optional] Sampling:
     → StockService::processSampling()
     → qty_total -= qty_sampling_converted
     → StockMovement: 'Sampling' (-qty)
  
  2. Tentukan status:
     → Release:
         qty_available = max(0, qty_total - qty_reserved)
         Stock siap dipakai / dibooking
     → Tolak:
         qty_available = 0
         Stock tidak bisa dipakai
     → Karantina:
         qty_available = 0
         Masih bisa di-proses ulang nanti

  3. [Optional] Upload COA file
```

### 7.3 Filter Antrian QC

- `warehouses_category`: Gudang Bahan Baku / Gudang Bahan Pengemas / Gudang Produk Jadi / all
- Search: batch_number, item_name, supplier

### 7.4 Filter Riwayat QC

- `warehouses_category`
- `status_qc`: Release / Tolak
- `date_from` / `date_to`
- Search

---

## 8. ALUR RETUR BARANG

### 8.1 Retur Barang (Bahan Baku)

**Route prefix:** `/portal/warehouse/retur-barang`
**Controller:** `ReturBarangController`
**Service:** `StockService::returnStock()`, `StockService::reverseReturn()`

```
[WAREHOUSE] Buat retur
  → GET /warehouse/retur-barang/create
  → Pilih PO dengan status Partial/Received/Return
  → Pilih item (INGREDIENT only) dengan qty_received > 0
  → Pilih stock batch dan input qty_retur per batch
  → POST /warehouse/retur-barang (store)

Proses store:
  1. Buat ReturBarang header + ReturBarangItem per batch
  2. Untuk setiap batch:
     StockService::returnStock()
     → qty_total -= qty_retur
     → Jika Release: qty_available = max(0, qty_available - qty_retur)
     → Jika qty_total <= 0: status_qc = 'Tolak', qty_available = 0
     → StockMovement: 'Reject' (-qty)
  3. ProcurementOrderItem.qty_received -= qty_retur
  4. Recalculate PO status

[HAPUS RETUR] — Reverse
  → DELETE /warehouse/retur-barang/{returBarang}
  StockService::reverseReturn()
  → qty_total += qty
  → Jika status_qc was 'Tolak' dan qty_total > 0: status_qc = 'Check QC'
  → Jika Release: qty_available += qty
  → StockMovement: 'Masuk' (+qty)
  → ProcurementOrderItem.qty_received += qty_retur
```

### 8.2 Retur Barang Kemasan

**Route prefix:** `/portal/warehouse/retur-barang-kemasan`
**Controller:** `ReturBarangKemasanController`

Logika identik dengan ReturBarang, hanya untuk item type `PACKAGING`.

### 8.3 Endpoint Retur Barang

| Route | Method | Fungsi | Permission |
|-------|--------|--------|------------|
| `/` | GET | index daftar retur | wh-ing.return.view |
| `/create` | GET | form create | wh-ing.return.create |
| `/` | POST | store | wh-ing.return.create |
| `/{returBarang}` | GET | show detail | wh-ing.return.view |
| `/{returBarang}` | DELETE | hapus (reverse) | wh-ing.return.delete |
| `/api/po-items` | GET | API items PO untuk form retur | — |

---

## 9. ALUR PPIC — MATERIAL CHECK

**Route prefix:** `/portal/ppic/material-check`
**Controller:** `PpicMaterialCheckController`
**Service:** `MaterialRequirementService`, `StockService`

### 9.1 Alur Lengkap

```
[PPIC] Pilih Finish Good PO (status PROCESS_PO, category FG)
  → GET /ppic/material-check (index)
  
[PPIC] Buat cek bahan baru
  → GET /ppic/material-check/create
  → Pilih PO item (produk), input qty_produksi + overhead
  → POST /ppic/material-check (store)

Proses store (MaterialRequirementService::runCheck()):
  Step 1: totalProduksi = calculateTotalProduksi(qty, netto, overheadType, overheadValue)
          qty × netto (None)
          qty × netto × (1 + overhead%/100) (Persentase)
          (qty × netto) + overheadNominal (Nominal)
  
  Step 2: fetchFormula(formulaId) — validasi status = 'release'
  
  Step 3: Untuk setiap FormulaDetail:
          qty_kebutuhan = (percentage / 100) × totalProduksi
  
  Step 4: Cek stock availability:
    SELECT SUM(qty_available) FROM t_stock 
    WHERE status_qc = 'Release'
      AND item_type = 'IngredientsTechnical'
      AND (expiry_date IS NULL OR expiry_date >= today)
      AND item_id IN (
        SELECT id FROM m_ingredients_technical 
        WHERE ingredient_master_id = ?
      )
    Jika stok >= kebutuhan → 'CUKUP'
    Jika stok <  kebutuhan → 'KURANG'
    selisih_kekurangan = max(0, kebutuhan - stok)
  
  Step 5-6: Simpan PpicMaterialCheck + PpicMaterialCheckDetail

[PPIC] Lihat hasil check
  → GET /ppic/material-check/{check} (show)

[PPIC] Booking stock untuk bahan yang CUKUP
  → POST /ppic/material-check/{check}/booking       (single batch)
  → POST /ppic/material-check/{check}/booking-multi  (multi batch)
  → StockService::bookStock()
  → qty_available -= qty, qty_reserved += qty
  → StockReserve: status='Pending', reference_no=po_number

[PPIC] Cancel booking
  → POST /ppic/material-check/{check}/cancel-booking
  → StockService::cancelBooking()
  → qty_available += qty, qty_reserved -= qty
  → Reserve status = 'Cancelled'

[PPIC] Buat Purchase Request untuk bahan KURANG
  → POST /ppic/material-check/{check}/create-purchase-request  (single)
  → POST /ppic/material-check/{check}/bulk-purchase-request    (bulk)
  → Bikin PR dengan item referencing ingredient_master_id
  → Link pr_item_id ke check detail

[PPIC] Ganti ingredient/supplier
  → POST /ppic/material-check/{check}/update-ingredient
  → Jika ganti ingredient: original_ingredient_master_id disimpan, rnd_approval_status='pending'
  → Notifikasi R&D

[PPIC] Refresh stock
  → POST /ppic/material-check/{check}/refresh-stock
  → Re-check qty_available untuk semua detail
```

### 9.2 Endpoint Material Check

| Route | Method | Fungsi | Permission |
|-------|--------|--------|------------|
| `/` | GET | index FG PO | ppic.material-check.view |
| `/history` | GET | history check | ppic.material-check.view |
| `/create` | GET | form create | ppic.material-check.create |
| `/` | POST | store check | ppic.material-check.create |
| `/{check}` | GET | show detail | ppic.material-check.view |
| `/{check}/refresh-stock` | POST | refresh stock availability | ppic.material-check.manage |
| `/{check}/create-purchase-request` | POST | bikin PR untuk 1 item KURANG | ppic.material-check.manage |
| `/{check}/bulk-purchase-request` | POST | bikin PR bulk | ppic.material-check.manage |
| `/{check}/update-ingredient` | POST | ganti ingredient/supplier | ppic.material-check.manage |
| `/{check}/booking` | POST | booking single batch | ppic.material-check.manage |
| `/{check}/booking-multi` | POST | booking multi batch | ppic.material-check.manage |
| `/{check}/cancel-booking` | POST | cancel booking per detail | ppic.material-check.cancel-booking |
| `/get-batches` | GET | API batch FEFO | — |
| `/get-batches-cascade` | GET | API batch untuk cascade | — |
| `/get-stock-uom` | GET | API UOM dari stock | — |
| `/get-ingredient-masters` | GET | API search ingredient | — |
| `/get-pr-progress` | GET | API progress tree | — |
| `/{check}/get-suppliers` | GET | API suppliers by ingredient | — |

### 9.3 Filter Index Material Check

- PO list: `po_category = 'Finish Good'`, `status = 'PROCESS_PO'`
- Search: po_number, customer name, product name
- Paginate 20

### 9.4 Filter History

- `date_from` / `date_to`
- Search: PO number, product name, brand, creator
- Non-admin hanya lihat punya sendiri

### 9.5 FEFO Batch Selection

```
getBatches() — untuk Select2:
  ORDER BY expiry_date ASC, date_in ASC, id ASC
  WHERE status_qc = 'Release'
    AND item_type = 'IngredientsTechnical'
    AND (expiry_date IS NULL OR expiry_date >= today)
    AND qty_available > 0
    AND ingredient_master_id IN (via item_id → m_ingredients_technical)
  Cursor pagination: next_after
```

---

## 10. ALUR PPIC — PRODUKSI

**Route prefix:** `/portal/ppic/produksi`
**Controller:** `ProduksiController`

### 10.1 Alur

```
[PPIC] Buat rencana produksi
  → GET /ppic/produksi/create
  → Pilih material check (via apiChecks) — minimal 80% detail CUKUP
  → Input: production_date, machine_id, lot count, qty per lot
  → POST /ppic/produksi (store)

Proses store:
  1. Validasi sisa qty produksi (check.qty_produksi - sudah diproduksi)
  2. Buat Production header (production_no, check_id, product_id, ...)
  3. Buat ProductionItem per batch/lot (batch_no, qty, status='pending')

[PPIC] Update status batch
  → PUT /ppic/produksi/item/{item}/update
  → Status: pending → planned → in_progress → completed → rejected

[PPIC] Print rencana produksi
  → GET /ppic/produksi/print-rencana (PDF)
  → GET /ppic/produksi/print-batch (PDF per batch)
```

### 10.2 Endpoint Produksi

| Route | Method | Fungsi | Permission |
|-------|--------|--------|------------|
| `/` | GET | index daftar produksi | ppic.produksi.view |
| `/create` | GET | form create | ppic.produksi.create |
| `/create/{check}` | GET | create with pre-selected check | ppic.produksi.create |
| `/` | POST | store | ppic.produksi.create |
| `/{production}/show` | GET | show detail | ppic.produksi.view |
| `/item/{item}/show` | GET | show item detail | ppic.produksi.view |
| `/item/{item}/update` | PUT | update item status/qty | ppic.produksi.update |
| `/{item}/update-rencana` | POST | update production_date/status | ppic.produksi.update |
| `/print-rencana` | GET | PDF rencana produksi | ppic.produksi.view |
| `/print-batch` | GET | PDF batch card | ppic.produksi.view |
| `/api/checks` | GET | API eligible checks | ppic.produksi.view |

### 10.3 Filter Index Produksi

- `status`: pending / planned / in_progress / completed / rejected / all
- `date_from` / `date_to`: range production_date
- `search`: batch_no, product name
- Filter print: date range, status, batch

### 10.4 Generate Production Number

```
production_no: PRO/YYYY/MM/XXXX
batch_no:      BATCH/YYYYMMDD/XXXX/YYY
```

### 10.5 Catatan Penting

- **Produksi TIDAK otomatis mengurangi stock bahan baku.** 
- Material consumption terjadi saat Warehouse melakukan release dari booking PPIC via `GudangBBController::prosesKeluar()` → `StockService::releaseStock()`.
- **Produksi TIDAK otomatis menambah stock produk jadi.**
- Finished goods receipt dilakukan manual di `GudangPJController::store()`.

---

## 11. ALUR PPIC — FORMULA REVISION

**Route prefix:** `/portal/ppic/formula-revision`
**Controller:** `PpicFormulaRevisionController`

### 11.1 Alur

```
[PPIC] Mengajukan revisi formula
  → POST /ppic/formula-revision (store)
  → Pilih jenis perubahan: replace (ganti ingredient) / add (tambah ingredient)
  → Alasan, ingredient lama + baru
  → Notifikasi R&D (via employee division notification)
  → Check detail: rnd_approval_status = 'pending'

[R&D] Proses revisi
  → POST /ppic/formula-revision/{revision}/process
  → Status revision: 'in_progress'
  → Redirect ke halaman formula untuk trial baru

[R&D] Selesaikan revisi
  → POST /ppic/formula-revision/{revision}/complete
  → Status revision: 'selesai'
  → Link new_formula_id
  → Check detail: rnd_approval_status = 'approved'
  → Notifikasi PPIC

[R&D] Tolak revisi
  → POST /ppic/formula-revision/{revision}/reject
  → Status revision: 'ditolak'
  → Reset detail: original_ingredient_master_id = NULL
  → Check detail: rnd_approval_status = 'rejected'
  → Notifikasi PPIC
```

### 11.2 Endpoint

| Route | Method | Fungsi | Permission |
|-------|--------|--------|------------|
| `/` | GET | index daftar revisi | ppic.formula-revision.view |
| `/` | POST | store (ajukan revisi) | ppic.formula-revision.create |
| `/{revision}/process` | POST | R&D mulai proses | ppic.formula-revision.process |
| `/{revision}/complete` | POST | R&D selesai | ppic.formula-revision.complete |
| `/{revision}/reject` | POST | R&D tolak | ppic.formula-revision.reject |

### 11.3 Filter Index Revisi

- `status`: pending / in_progress / selesai / ditolak / all
- Non-Admin/R&D hanya lihat punya sendiri

### 11.4 Status Revisi

```
pending ──→ in_progress ──→ selesai
                      └──→ ditolak
```

---

## 12. RUMUS & PERHITUNGAN STOCK

### 12.1 UOM Conversion

```
// UnitConverter::toLowest()
kg  → gram: × 1000
L   → ml:   × 1000
gr  → gr:   × 1
ml  → ml:   × 1
pcs / box / unit / set / pack / roll / sheet → × 1

// UnitConverter::fromLowest()
gram → kg:  ÷ 1000
ml   → L:   ÷ 1000
```

### 12.2 Stock Quantity Fields

```php
$stock->qty_total     // Total fisik di gudang (dalam satuan terkecil: gram/ml)
$stock->qty_available // Siap pakai = bisa dibooking/dikeluarkan
$stock->qty_reserved  // Sudah dibooking PPIC, belum dikeluarkan

// Relasi:
qty_total = qty_available + qty_reserved + (sampling/retur) // setelah QC Release
```

### 12.3 QC Status Impact

| Status | qty_available | Bisa dibooking? | Bisa dikeluarkan? |
|--------|---------------|-----------------|-------------------|
| Check QC | 0 | ❌ | ❌ |
| Release | max(0, total - reserved) | ✅ | ✅ |
| Tolak | 0 | ❌ | ❌ |
| Karantina | 0 | ❌ | ❌ |

### 12.4 Batch Code Generation

```
Format: {PREFIX}{MMYY}-{NNN}{Letter}
Contoh: BB0426-001A, BB0426-001B, BK0426-002

Prefix:
  BB = Gudang Bahan Baku (INGREDIENT)
  BK = Gudang Bahan Pengemas (PACKAGING)

Letter:
  Jika 1 kemasan → tanpa letter (BB0426-005)
  Jika >1 kemasan → A, B, C, ..., Z, AA, AB, ...
```

### 12.5 Perhitungan Harga PO (Procurement Order)

```
idr_result  = (kurs × price_foreign) + price_idr
total_price = idr_result × quantity × (1 - discount_percent / 100)
```

### 12.6 Perhitungan Grand Total PO

```
subtotal        = SUM(all items.total_price)
discount_amount = subtotal × discount_percentage / 100   (jika mode percentage)
discount_amount = discount_nominal                        (jika mode nominal)
after_discount  = subtotal - discount_amount
tax_amount      = after_discount × tax_rate / 100         (jika is_ppn = true)
grand_total     = after_discount + tax_amount
```

### 12.7 Perhitungan Material Requirement

```
totalProduksi (None):       qty_produksi × netto_produk
totalProduksi (Persentase): (qty_produksi × netto_produk) × (1 + overhead_value / 100)
totalProduksi (Nominal):    (qty_produksi × netto_produk) + overhead_value

qty_kebutuhan = (percentage / 100) × totalProduksi   // per ingredient di formula

stok_gudang = SUM(qty_available) WHERE status_qc='Release' AND item_type='IngredientsTechnical' AND not expired

status_ketersediaan = stok_gudang >= qty_kebutuhan ? 'CUKUP' : 'KURANG'
selisih_kekurangan  = max(0, qty_kebutuhan - stok_gudang)
```

### 12.8 Reverse Conversion (BookStock → Release)

```php
// Saat booking, qty dalam converted unit (gram)
// Original qty dihitung dari rasio:
ratio       = original_qty / converted_qty   // dari stock record
originalQty = qty_booking × ratio
```

---

## 13. RINGKASAN MUTASI STOCK

### 13.1 Stock INCREASE (+)

| Skenario | Method | qty_total | qty_available | qty_reserved | status_qc | Movement |
|----------|--------|-----------|---------------|--------------|-----------|----------|
| Terima dari PO | `receiveStock()` | +qty | 0 | 0 | 'Check QC' | Masuk (+qty) |
| Terima manual BB | `receiveStock()` | +qty | 0 | 0 | 'Check QC' | Masuk (+qty) |
| Terima manual BK | `receiveStock()` | +qty | 0 | 0 | 'Check QC' | Masuk (+qty) |
| Terima FG (PJ) | Direct create | +qty | 0 | 0 | 'Check QC' | Masuk (+qty) |
| Stok Awal (Release) | Direct create | +qty | +qty | 0 | As set | Stok Awal |
| Stok Awal (Check QC) | Direct create | +qty | 0 | 0 | 'Check QC' | Stok Awal |
| QC Release | `updateQcStatus()` | — | max(0, total-reserved) | — | 'Release' | — |
| Reverse Return | `reverseReturn()` | +qty | +qty (jika Release) | — | 'Check QC' (jika was Tolak) | Masuk (+qty) |
| Cancel Booking | `cancelBooking()` | — | +qty | -qty | — | — |
| Partial Release (sisa) | `releaseStock()` | — | +sisa | -reserve.qty | — | — |

### 13.2 Stock DECREASE (-)

| Skenario | Method | qty_total | qty_available | qty_reserved | status_qc | Movement |
|----------|--------|-----------|---------------|--------------|-----------|----------|
| Release dari booking | `releaseStock()` | -qty | (+sisa if partial, -excess if over) | -reserve.qty | — | Keluar (-qty) |
| Direct release | `directRelease()` | -qty | -qty | — | — | Keluar (-qty) |
| Retur ke supplier | `returnStock()` | -qty | -qty (jika Release) | — | 'Tolak' (jika total=0) | Reject (-qty) |
| QC Sampling | `processSampling()` | -qty | — | — | — | Sampling (-qty) |
| QC Tolak | `updateQcStatus()` | — | 0 | — | 'Tolak' | — |
| QC Karantina | `updateQcStatus()` | — | 0 | — | 'Karantina' | — |
| Booking / Reserve | `bookStock()` | — | -qty | +qty | — | — |
| Cancel Booking | `cancelBooking()` | — | +qty | -qty | — | — |

### 13.3 Ringkasan Movement Types

| movement_type | Arti | qty_change |
|---------------|------|------------|
| Masuk | Barang masuk / reversal retur | +qty |
| Keluar | Barang keluar (produksi/rnd) | -qty |
| Sampling | Sampling QC | -qty |
| Reject | Retur ke supplier | -qty |
| Stok Awal | Initial stock entry | +qty |

---

## 14. PERMISSIONS / HAK AKSES

### 14.1 Purchasing

| Permission | Fungsi |
|------------|--------|
| `view purchase requests` | Lihat daftar PR |
| `create purchase requests` | Buat PR baru |
| `edit purchase requests` | Edit PR |
| `delete purchase requests` | Hapus PR |
| `approve purchase requests` | Review/approve item PR |
| `view all purchase requests` | Lihat semua PR (tidak terbatas milik sendiri) |
| `view procurement orders` | Lihat daftar PO |
| `create procurement orders` | Buat PO baru |
| `edit procurement orders` | Edit PO |
| `delete procurement orders` | Hapus PO |

### 14.2 Warehouse — Bahan Baku

| Permission | Fungsi |
|------------|--------|
| `wh-ing.purchase.view` | Lihat pembelian (PO) |
| `wh-ing.stock.view` | Lihat stok |
| `wh-ing.stock.create` | Terima manual |
| `wh-ing.stock.edit` | Edit stok |
| `wh-ing.stock.delete` | Hapus stok |
| `wh-ing.stock.release` | Keluarkan stok |
| `wh-ing.booking.cancel` | Cancel booking |
| `wh-ing.return.view` | Lihat retur |
| `wh-ing.return.create` | Buat retur |
| `wh-ing.return.delete` | Hapus retur |

### 14.3 Warehouse — Bahan Pengemas

| Permission | Fungsi |
|------------|--------|
| `wh-bk.purchase.view` | Lihat pembelian |
| `wh-bk.stock.view` | Lihat stok |
| `wh-bk.stock.create` | Terima manual |
| `wh-bk.stock.edit` | Edit stok |
| `wh-bk.stock.delete` | Hapus stok |
| `wh-bk.stock.release` | Keluarkan stok |
| `wh-bk.return.view` | Lihat retur |
| `wh-bk.return.create` | Buat retur |
| `wh-bk.return.delete` | Hapus retur |

### 14.4 Quality Control

| Permission | Fungsi |
|------------|--------|
| `qc.view` | Lihat antrian & riwayat QC |
| `qc.process` | Proses QC (sampling, release, tolak) |

### 14.5 PPIC

| Permission | Fungsi |
|------------|--------|
| `ppic.material-check.view` | Lihat material check |
| `ppic.material-check.create` | Buat material check |
| `ppic.material-check.manage` | Manage (booking, PR, ganti ingredient) |
| `ppic.material-check.cancel-booking` | Cancel booking |
| `ppic.produksi.view` | Lihat produksi |
| `ppic.produksi.create` | Buat rencana produksi |
| `ppic.produksi.update` | Update status produksi |
| `ppic.formula-revision.view` | Lihat revisi formula |
| `ppic.formula-revision.create` | Ajukan revisi formula |
| `ppic.formula-revision.process` | Proses revisi (R&D) |
| `ppic.formula-revision.complete` | Selesaikan revisi (R&D) |
| `ppic.formula-revision.reject` | Tolak revisi (R&D) |

---

## 15. ENDPOINT ROUTES LENGKAP

### 15.1 Ringkasan Prefix Routes

| Prefix | Module |
|--------|--------|
| `/portal/purchase-requests` | Purchase Request |
| `/portal/procurement-orders` | Procurement Order |
| `/portal/warehouse/raw-material` | Gudang Bahan Baku |
| `/portal/warehouse/packaging` | Gudang Bahan Pengemas |
| `/portal/warehouse/finish-good` | Gudang Produk Jadi |
| `/portal/warehouse/penerimaan-po` | Penerimaan dari PO |
| `/portal/warehouse/retur-barang` | Retur Bahan Baku |
| `/portal/warehouse/retur-barang-kemasan` | Retur Kemasan |
| `/portal/warehouse/qc` | Quality Control |
| `/portal/warehouse/ppic` | PPIC Booking |
| `/portal/warehouse/stock-movement` | Riwayat Pergerakan Stok |
| `/portal/warehouse/initial-stock` | Stok Awal |
| `/portal/ppic/material-check` | PPIC Material Check |
| `/portal/ppic/produksi` | PPIC Produksi |
| `/portal/ppic/formula-revision` | PPIC Revisi Formula |

### 15.2 Key Service Classes

| Service | Path | Fungsi |
|---------|------|--------|
| `StockService` | `app/Services/StockService.php` | Semua mutasi stock (receive, sampling, qc, booking, release, return) |
| `MaterialRequirementService` | `app/Services/MaterialRequirementService.php` | Cek kebutuhan bahan PPIC |
| `BatchCodeGenerator` | `app/Helpers/BatchCodeGenerator.php` | Generate batch number |
| `UnitConverter` | `app/Helpers/UnitConverter.php` | Konversi satuan (kg↔gr, L↔ml) |

### 15.3 Key Models

| Model | Table | Fungsi |
|-------|-------|--------|
| `Stock` | `t_stock` | Central stock entity |
| `StockMovement` | `t_stock_movement` | Riwayat mutasi stock |
| `StockReserve` | `t_stock_reserve` | Booking PPIC |
| `StockCoa` | `t_stock_coa` | Certificate of Analysis |
| `ProcurementOrder` | `t_procurement_order` | PO header |
| `ProcurementOrderItem` | `t_procurement_order_item` | PO items |
| `PurchaseRequest` | `t_purchase_request` | PR header |
| `PurchaseRequestItem` | `t_purchase_request_item` | PR items |
| `GoodsReceipt` | `t_goods_receipts` | Penerimaan barang |
| `GoodsReceiptItem` | `t_goods_receipt_items` | Items penerimaan |
| `ReturBarang` | `t_retur_barang` | Retur header |
| `ReturBarangItem` | `t_retur_barang_item` | Retur items |
| `PpicMaterialCheck` | `t_ppic_material_check` | Cek bahan header |
| `PpicMaterialCheckDetail` | `t_ppic_material_check_detail` | Detail cek bahan |
| `Production` | `t_production` | Produksi header |
| `ProductionItem` | `t_production_items` | Batch produksi |
| `PpicFormulaRevision` | `t_ppic_formula_revision` | Revisi formula |
| `PpicFormulaRevisionItem` | `t_ppic_formula_revision_item` | Item revisi |
| `Formula` | `t_formula` | Formula/BOM |
| `FormulaDetail` | `t_formula_detail` | BOM line items |
| `IngredientsTechnical` | `m_ingredients_technical` | Technical spec ingredient |
| `IngredientMaster` | `m_ingredient_master` | Master ingredient |
| `PackagingType` | `m_packaging_type` | Master kemasan |
| `Supplier` | `m_supplier` | Supplier |
| `Warehouse` | `m_warehouse` | Gudang |
