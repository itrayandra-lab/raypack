# Hasil Telusur Data Procurement Order → Penerimaan Barang → Stok

Sumber: `https://erp_new_latest.test/portal/procurement-orders`
Database: `erp_041` (MySQL) · Tabel utama: `t_procurement_order`

---

## 1. PO `026/BB-P/LCA-N/8/2026` — ID = 66

### Header (`t_procurement_order`) — kondisi saat pertama dicek (24/08)

| Field | Nilai |
|---|---|
| id | 66 |
| po_number | 026/BB-P/LCA-N/8/2026 |
| po_date | 21/08/2026 |
| status | **Sent** (Dikirim ke Supplier) — saat ini sudah jadi **Received**, lihat bagian 2 |
| supplier_id | 53 |
| subtotal | Rp76.000 |
| is_ppn | true — tarif 11% → PPN Rp8.360 |
| grand_total | **Rp84.360** |
| sent_date / received_date | null / null |
| created_by | 39 |
| created_at | 21/08/2026 11:30:10 |
| updated_at | 24/08/2026 08:33:27 |

### Supplier (`m_supplier` id=53)

| Field | Nilai |
|---|---|
| supplier_code | DEH |
| prefix + name | PT Dehasa Kimia |
| address | Jl. Karanggan Muda Desa No.02, Gn. Putri, Kab. Bogor, Jawa Barat 16960 |
| phone | 085710065828 |

### Dibuat Oleh (`users` id=39)

RIZA MUFARIDA AKHSIN S.Si — rizamufaridaakhsin@gmail.com

### Item (1) — `t_procurement_order_item.id=114`

| Field | Nilai |
|---|---|
| item_type | INGREDIENT |
| item_id | 154 → `m_ingredients_technical`: "PALMAC 99-14" (ingredient_master_id 553, supplier_id 53) |
| item_name | PALMAC 99-14 |
| quantity | 1 kg (`m_uom.id=4`) |
| qty_received | 0 |
| currency_code / kurs | IDR / 1.0000 |
| price_idr | Rp76.000 |
| discount_percent | 0% |
| total_price | Rp76.000 |
| purchase_request_item_id | null (bukan dari PR) |

**Perhitungan**: 76.000 + PPN 11% (8.360) = **84.360** ✓ (tanpa diskon, tanpa biaya tambahan)

### Relasi Lain (kondisi awal sebelum penerimaan)

- Additional costs: tidak ada
- Retur Barang (`t_retur_barang`): tidak ada
- Penerimaan barang: awalnya belum ada → sudah diterima 25/08, lihat bagian 2
- Cash Flow (`t_cash_flows`): belum ada

Catatan: nomor dibuat manual — tidak mengikuti auto-format `generatePoNumber()` yang menghasilkan `001/PO/{COMPANY}/{Bulan}/{Tahun}`.

---

## 2. Penerimaan Barang dari PO — GR2608-0028 (`t_goods_receipts.id=72`)

URL proses: `portal/warehouse/penerimaan-po/create?po_id=66&item_id=114` → hasil redirect ke `portal/warehouse/penerimaan-po/72`

### Header Penerimaan (`t_goods_receipts` id=72)

| Field | Nilai |
|---|---|
| receipt_number | **GR2608-0028** |
| procurement_order_id | 66 |
| destination | Gudang Bahan Baku |
| received_date | 25/08/2026 |
| supplier_id | 53 |
| status | confirmed |
| created_by_id | 24 |
| created_at | 25/08/2026 20:22:15 |

### Item Penerimaan (`t_goods_receipt_items.id=54`)

| Field | Nilai |
|---|---|
| procurement_order_item_id | 114 |
| description | PALMAC 99-14 |
| qty | 1,000 kg (`unit_id`=4) |
| batch_number | **BB0826-030** |
| expired_date / coa_file | null / null |

### Stok yang Dibuat ✓ — `t_stock.id=956`

| Field | Nilai |
|---|---|
| batch_number | BB0826-030 |
| item_type / item_id | IngredientsTechnical / 154 (PALMAC 99-14) |
| warehouse_id | 1 → "Gudang Bahan Baku" |
| warehouses_category | Gudang Bahan Baku |
| item_category | Serbuk |
| konversi satuan | original 1 kg (`uom_id`=4) → **1.000 gr** (`converted_uom_id`=3) |
| qty_total | 1.000 gr ✓ |
| qty_available | **0** ← karena menunggu QC |
| qty_reserved | 0 |
| status_qc | **Check QC** |
| po_reference | 026/BB-P/LCA-N/8/2026 |

### Kartu Stok ✓ — `t_stock_movement.id=3076`

| Field | Nilai |
|---|---|
| movement_type | Masuk |
| qty_change | +1.000 gr (original 1 kg) |
| batch_number | BB0826-030 |
| reference_no | 026/BB-P/LCA-N/8/2026 |
| transaction_date | 25/08/2026 |
| created_by | 24 |

### Dampak ke PO

| Perubahan | Sebelum | Sesudah |
|---|---|---|
| `t_procurement_order_item.qty_received` (id 114) | 0 | **1,0000** |
| Status PO 66 | Sent | **Received** |

**Kesimpulan cek**: stok SUDAH MASUK (qty_total 1.000 gr tercatat di Gudang Bahan Baku dengan kartu stok Masuk), TAPI `qty_available = 0` karena status QC masih `Check QC`. Sesuai logika `StockService.php:91`:

```php
'qty_available' => $statusQc === 'Release' ? $qtyTotal : 0,
```

Stok baru bisa dibooking/dipakai produksi setelah QC merilis batch BB0826-030 (via `updateQcStatus()` di `StockService.php:201-221`: saat Release → `qty_available = qty_total − qty_reserved`). Notifikasi otomatis juga sudah dikirim ke divisi PUR ("Barang Diterima") dan QC ("Stok Baru — Perlu QC").

---

## 3. Hasil QC Batch BB0826-030 — DITOLAK

URL proses: `portal/warehouse/qc/proses/956` → submit ke `portal/warehouse/qc/update/956`

### Kondisi Stok Setelah QC (`t_stock.id=956`)

| Field | Sebelum QC | Sesudah QC |
|---|---|---|
| status_qc | Check QC | **Tolak** |
| qty_available | 0 | **0** (tetap 0) |
| qty_total | 1.000 gr | 1.000 gr (tidak berubah) |
| qty_reserved | 0 | 0 |
| last_updated | 25/08 20:22:15 | 25/08 20:27:27 |

Riwayat status (dari notifikasi): sempat diubah ke **Karantina** (20:26:53) lalu final **Tolak** (20:27:27).

### Efek Samping

- Notifikasi ke divisi PRD (Product Development): *"Hasil QC — Tolak"* tipe danger — "Bahan Baku PALMAC 99-14 (batch: BB0826-030) telah selesai QC dengan status Tolak" (`notifications.id=16337`).
- Kartu stok TIDAK bertambah movement baru — `updateQcStatus()` hanya mengubah `status_qc` + `qty_available`, tidak membuat record `t_stock_movement`.
- Tidak ada sampling (qty_sampling kosong), jadi `processSampling()` tidak dipanggil.

### Artinya

Batch **BB0826-030 ditolak QC**: walaupun secara fisik 1.000 gr tercatat di Gudang Bahan Baku, stok ini **tidak akan pernah bisa dibooking/dipakai** — karena `bookStock()` menolak stok yang bukan berstatus Release (`StockService.php:240-242`: *"Stok tidak dapat dibooking karena status QC: Tolak."*). Stok PO ini secara praktis hangus di sisi sistem; penanganan lanjutan (retur ke supplier / pembuangan) dilakukan lewat modul Retur Barang.

---

## 4. Alur Code Satu per Satu

### Route

`routes/web.php:340-351` — prefix portal:

```
GET    portal/procurement-orders                          -> index   (list + DataTables AJAX)
GET    portal/procurement-orders/create                   -> create
POST   portal/procurement-orders                          -> store
GET    portal/procurement-orders/{id}                     -> show    (detail)
GET    portal/procurement-orders/{id}/edit                -> edit
PUT    portal/procurement-orders/{id}                     -> update
DELETE portal/procurement-orders/{id}                     -> destroy
PATCH  portal/procurement-orders/{id}/status              -> updateStatus
POST   portal/procurement-orders/{id}/delivery            -> updateDelivery
POST   portal/procurement-orders/{id}/charge-in           -> storeChargeIn
GET    portal/procurement-orders/export/excel             -> exportExcel
GET    portal/procurement-orders/{id}/pdf                 -> preview PDF
```

Semua endpoint dijaga middleware `permission:view/edit/create/delete procurement orders`.

### Alur List & Pencarian (`ProcurementOrderController.php:177-268`)

1. Request non-AJAX → render view `pages.admin.purchasing.procurement_order.index` + counts per status + daftar supplier.
2. Request AJAX (DataTables) → query `ProcurementOrder::with(['supplier','createdBy'])`.
3. Filter opsional:
   - `status_filter` → `where('status', ...)`
   - `supplier_id` → `where('supplier_id', ...)`
   - `po_number` → `where('po_number', 'like', '%...%')` ← dipakai untuk mencari `026/BB-P/LCA-N/8/2026`
   - `date_from` / `date_to` → `whereDate('po_date', ...)`

### Alur Create/Store (`store()`, baris 350-440)

1. Validasi input (po_number unique, supplier exists, items array min 1).
2. `DB::transaction`:
   - Buat header PO dengan `status = 'Draft'`, hitung tax_rate dari attribute `TAXS` jika PPN aktif.
   - Tiap item dihitung via `ProcurementOrderItem::calcTotals()` lalu disimpan (`qty_received = 0`).
   - Simpan biaya tambahan `charge_ex` (masuk grand total).
3. `recalculateTotals()` (model baris 71-88): subtotal = Σ total_price; grand_total = subtotal − diskon + PPN + Σ charge_ex.

### Alur Detail (`show()`, baris 442-456)

Load relasi: supplier, createdBy, items.uom, items.packagingType.product.brand, items.purchaseRequestItem.purchaseRequest, additionalCosts → view `show.blade.php`. Hitung qty retur per item dari `ReturBarangItem`.

### Siklus Status (`updateStatus()`, baris 893-935)

Transisi valid:

```
Draft      -> [Sent, Cancelled]
Sent       -> [InDelivery, Cancelled]
InDelivery -> [Partial, Received, Cancelled]
Partial    -> [Received, Return, Cancelled]
Received   -> [Return]
Return     -> []  (final)
Cancelled  -> []  (final)
```

- Transisi ilegal ditolak HTTP 422.
- Saat menjadi `Sent`: buat notifikasi "PO Dikirim ke Supplier" untuk divisi Gudang (WHS).

Tombol di halaman list:

- Status Draft → tombol "Kirim ke Supplier" (`btn-send-po`)
- Status Sent → tombol "Antar" (`btn-delivery-quick`, set InDelivery + info delivery sekaligus) ← posisi PO 026 saat pertama dicek (sekarang sudah Received)
- Status Return → menu "Lihat Retur"

### Alur Info Pengiriman (`updateDelivery()`, baris 937-990)

Update `sent_date`, `received_date`, `delivery_note`, `sender_name`, `delivery_notes`, upload `delivery_attachment` (pdf/jpg/png max 2MB → `storage/procurement_orders/delivery`). Jika `sent_date` berubah → notifikasi "Barang Akan Datang" ke divisi WHS.

Catatan penting: tombol "Kirim ke Supplier" HANYA mengubah status; kolom `sent_date` baru terisi lewat `updateDelivery()`. Itulah kenapa PO 026 berstatus `Sent` tapi `sent_date` masih null.

### Alur Lanjutan (setelah Sent)

1. Tombol "Antar" → status jadi `InDelivery`.
2. Selanjutnya boleh ke `Partial`, `Received`, atau `Cancelled`.
3. Penerimaan barang di gudang via `PenerimaanDariPoController.php` (redirect balik ke list PO, baris 403) → mengisi `qty_received` pada item.
4. Jika barang bermasalah → modul Retur (`ReturBarang`, tabel `t_retur_barang` + items, referensi `procurement_order_id`) → status `Return`.
5. Biaya internal (charge_in) via `storeChargeIn()` — TIDAK masuk grand total dan tidak di-print.

### Alur Penerimaan Barang dari PO (terbukti lewat GR2608-0028)

Route: `routes/web.php:963-973` — prefix `warehouse/penerimaan-po`, controller `PenerimaanDariPoController` (invoke).

Form create (`create()`, baris 103-175):

1. Load PO by `po_id`, filter item by `item_id` bila ada.
2. Hitung per item: `qty_sudah_diterima` (dari GoodsReceiptItem confirmed), `qty_sisa = quantity − qty_received`.
3. Auto-select gudang sesuai tipe item: INGREDIENT → "Gudang Bahan Baku", PACKAGING → "Gudang Kemasan".
4. Generate kode batch via AJAX `generateBatchCodes()` (helper `BatchCodeGenerator`, prefix BB/BK).

Simpan (`store()`, baris 180-449) — semua dalam satu transaksi DB:

1. Buat `GoodsReceipt` dengan `status = 'confirmed'` dan nomor via `GoodsReceipt::generateReceiptNumber()`.
2. Per item:
   - Validasi qty tidak melebihi sisa.
   - Upload file COA (opsional, maks 10MB).
   - Konversi satuan untuk INGREDIENT: kg→gr, L→ml (baris 264-274); PACKAGING tanpa konversi.
   - Resolve `item_id` agar selalu merujuk `m_ingredients_technical.id` (baris 291-314).
   - Panggil `StockService::receiveStock()` → membuat record `t_stock` per kemasan/batch + kartu stok `t_stock_movement` tipe "Masuk"; `qty_available` hanya terisi jika QC langsung Release, selain itu 0.
   - Buat log `GoodsReceiptItem` berisi batch numbers.
   - Increment `qty_received` pada PO item (baris 378).
3. Update status PO: semua item penuh → `Received`, sebagian → `Partial` (baris 381-392).
4. Notifikasi ke divisi PUR ("Barang Diterima") dan QC ("Stok Baru — Perlu QC") (baris 394-422).

Hapus penerimaan (`destroy()`, baris 473-588): dikunci jika stok sudah dibooking/pakai/sampling; mengembalikan `qty_received`, hapus stock + movement + COA, lalu recalculate status PO (kembali ke `Sent` jika tidak ada yang diterima).

Alur setelahnya — QC (terbukti lewat proses QC stock id=956):

Route: `routes/web.php:1092-1101` — prefix `warehouse/qc`, controller `QcController`:

```
GET  /bahan-baku        -> antrian   (stok status_qc IN Check QC, Karantina)
GET  /proses/{stock}    -> prosesQc  (form QC per batch)
POST /update/{stock}    -> updateQc  (submit hasil QC)
GET  /riwayat           -> riwayat   (status_qc IN Release, Tolak)
```

1. `prosesQc()` (`QcController.php:171-185`): load stok + relasi + movement terakhir tipe "Sampling".
2. `updateQc()` (`QcController.php:193-294`), validasi status harus `Release|Tolak|Karantina`:
   - Jika ada qty_sampling > 0 → `StockService::processSampling()` dulu (mengurangi qty_total + buat movement "Sampling").
   - Lalu `StockService::updateQcStatus()` (`StockService.php:205-227`) dalam transaksi:
     - Release → `qty_available = qty_total − qty_reserved`
     - Tolak → `qty_available = 0`
     - Karantina → `qty_available = 0`
   - Upload COA bila ada file → simpan ke `t_stock_coa`.
   - Notifikasi "Hasil QC — {status}" ke divisi PRD (tipe success/danger/warning sesuai status).
3. Setelah Release, stok bisa dibooking via `bookStock()` (`StockService.php:234-293`): wajib status_qc = Release, tidak kadaluwarsa, dan qty ≤ qty_available; mengurangi `qty_available`, menambah `qty_reserved`, lalu membuat record `t_stock_reserve` status Pending.
4. Jika ditolak seperti batch BB0826-030: stok permanen tidak bisa dibooking — penanganan lanjut lewat modul Retur Barang.

### Alur Retur Barang (warehouse/retur-barang)

Route: `routes/web.php:979-988` — controller `ReturBarangController`, permission `wh-ing.return.*`.

Entry point dari list PO: dropdown **Aksi** di `portal/procurement-orders` kini punya menu **"Retur Barang"** (`ProcurementOrderController@index`, blok aksi) yang muncul hanya untuk PO berstatus `Partial/Received/Return` dan user berpermission `wh-ing.return.create`. Link membawa query param `?po_id={id}`.

Form create dengan auto-select (`create()` + `create.blade.php`):

1. `create(Request)` menerima opsional `po_id`; hanya dipakai bila PO ada di daftar eligible (status `Partial/Received/Return` + punya item INGREDIENT `qty_received > 0`) — jika tidak, diabaikan dan form tampil normal.
2. View menerima `$selectedPoId`; option select memakai `old('procurement_order_id', $selectedPoId)` sehingga nilai validasi-gagal tetap menang.
3. JS setelah init Select2: `if ($('#select-po').val()) $('#select-po').trigger('change')` — memicu handler existing yang mengisi info box + memuat tabel item/batch via AJAX `getPoItems()`.

Simpan retur (`store()`) — dalam satu transaksi:

1. Buat header retur dengan nomor otomatis `{seq}/RTR/{bulan}/{tahun}`.
2. Per item/batch: buat `ReturBarangItem`, panggil `StockService::returnStock()` (kurangi qty_total + movement tipe Reject), lalu decrement `qty_received` di PO item.
3. Recalculate status PO: semua qty_received = 0 → `Return`; penuh lagi → `Received`; sebagian → `Partial`; kosong → `Sent`.
4. Hapus retur (`destroy()`) melakukan reversal lengkap (qty_received kembali, stok dikembalikan via `reverseReturn()`, status PO dihitung ulang).

### Bug yang Ditemukan & Sudah Diperbaiki — Konversi Satuan Retur

Retur `001/RTR/8/2026` (id=3, dibuat 25/08 20:46, alasan "barang warna kuning", qty 1.000 gr batch BB0826-030) membongkar bug satuan:

**Gejala**: setelah retur, `qty_received` PO item 114 menjadi **−999** — karena stok disimpan dalam gram (konversi 1 kg → 1.000 gr) sedangkan `qty_received` dalam kg, dan kode lama langsung mengurangi tanpa konversi (`decrement('qty_received', 1000)`).

**Perbaikan di `ReturBarangController.php`**:

1. Helper baru `convertReturQtyToPoQty()`: konversi qty retur (satuan stok) ke satuan PO memakai rasio `original_qty / converted_qty` dari record stok itu sendiri; stok tanpa konversi atau retur tanpa batch → qty dipakai apa adanya.
2. `store()` sekarang: kumpulkan total ekuivalen PO, validasi tidak melebihi `qty_received` (tolak dengan pesan jelas), lalu set `qty_received = max(0, lama − retur)` — mustahil minus.
3. `destroy()` juga diperbaiki: increment pakai nilai hasil konversi + clamp ke sisa quantity.

**Reparasi data**: retur sudah dihapus user (movement `CANCEL-001/RTR/8/2026`, stok balik utuh 1.000 gr, status_qc kembali Check QC), sehingga kondisi benar dikembalikan ke: `qty_received = 1.0000`, status PO = **Received**.

**Hasil verifikasi konversi**: 1000 gr→1 kg ✓ · 500 gr→0,5 kg ✓ · stok non-konversi→tanpa ubah ✓ · retur penuh→qty_received 0 (bukan −999) ✓

### Perbaikan Desain — Retur Tidak Lagi Mengubah Status QC (25/08)

Temuan: saat retur dibuat, `StockService::returnStock()` memaksa `status_qc = 'Tolak'` bila stok habis; saat retur dihapus, `reverseReturn()` me-reset `'Tolak'` → `'Check QC'`. Akibatnya vonis QC asli tertimpa operasi gudang (kasus nyata: batch BB0826-030 yang sudah divonis *Tolak* kembali jadi *Check QC* setelah returnya dihapus).

Prinsip perbaikan: **retur hanya mengubah qty; `status_qc` hanya boleh berubah lewat `updateQcStatus()` oleh QC.**

1. `returnStock()`: blok paksa `'Tolak'` dihapus. Tetap: kurangi `qty_total`, kurangi `qty_available` bila Release, `qty_available = 0` bila stok habis.
2. `reverseReturn()`: blok reset ke `'Check QC'` dihapus. Tetap: balikkan `qty_total`, balikkan `qty_available` bila Release.
3. `QcController@antrian`: antrian + kartu jumlah Check QC/Karantina kini difilter `qty_total > 0`, sehingga batch yang sudah habis diretur (tetap membawa status lamanya) tidak mengganggu antrean.

Hasil verifikasi (15 test, transaksi rollback): batch *Tolak* tetap Tolak setelah siklus retur-hapus ✓ · batch *Release* parsial/penuh: qty & available akurat, status tetap Release ✓ · batch *Check QC* tidak berubah ✓ · batch kosong tidak muncul di antrian ✓

### Label "Diretur" di Daftar QC (25/08)

Di halaman antrian QC (`portal/warehouse/qc/bahan-baku` dll., termasuk filter `?status_filter=Tolak`), kolom Status kini menampilkan badge tambahan **"Diretur"** bila batch pernah dikembalikan ke supplier:

1. Relasi baru `Stock::returBarangItems()` → `t_retur_barang_item` via `stock_id`.
2. `QcController@antrian`: eager load `returBarangItems.returBarang`, kolom status_badge diperluas.
3. Format: `<badge status> <span>Diretur (qty)</span>` dengan tooltip berisi nomor-nomor retur terkait.

Verifikasi dengan data nyata: stock 956 (BB0826-030, vonis Tolak, retur aktif) → `Tolak | Diretur (1,000)` tooltip "No. Retur: 001/RTR/8/2026" ✓; stock 948 (Tolak, belum diretur) → tanpa badge ✓

---

## 5. Konsep Resolusi Retur: Refund / PO Pengganti (25/08)

Prinsip utama: **PO lama = histori, tidak pernah dibuka lagi untuk menerima pengganti**. Rantai yang benar:

```
PO-001 (beli 1kg → terima → QC tolak 500g)
   └─ RETURN-001 (500g diretur ke supplier)
        ├─ Refund nilai X gram → dicatat di resolusi
        ├─ Ganti Y gram → PO-002 baru (Draft, linked ke PO-001 & RETURN-001)
        │     → kirim → terima → QC → stok
        └─ Sisa tanpa keputusan tetap tercatat sebagai "belum selesai"
```

### Skema baru (additive — tidak mengubah kolom existing)

1. `t_procurement_order` + kolom nullable: `original_po_id` (PO asal bila ini PO pengganti), `source_return_id` (return penyebab).
2. Tabel `t_return_resolutions` — keputusan supplier per item retur: `resolution_type ENUM(Replacement, Refund, NoAction)`, `qty` (satuan batch stok, mis. gr), `refund_amount`, `replacement_po_id`, `notes`, `decided_by/at`.
3. Model & relasi: `ReturnResolution`; `ProcurementOrder::originalPo()/sourceReturn()/replacements()`; `ReturBarang::resolutions()`; `ReturBarangItem::resolutions()/sisaBelumSelesai()/konversiKeSatuanPo()`.

### Alur baru di UI

1. **Detail retur** (`warehouse/retur-barang/{id}`): tabel item menampilkan qty batch vs ekuivalen satuan PO + "Sisa Belum Selesai". Panel **Keputusan Supplier**: catat *Diganti Barang / Uang Kembali / Tidak Diganti* per item; parsial boleh; validasi server memastikan Σ keputusan ≤ qty diretur (kasus 500g: ganti 300g + refund 200g = sah; lebih = ditolak). Refund wajib beri nominal Rp.
2. Keputusan *Diganti* yang belum dituangkan muncul di box **Buat PO Pengganti** → satu klik membuat **satu PO Draft**: item tersalin dari PO asal (harga/kurs/diskon ikut, qty dikonversi gr→kg via rasio batch), relasi `original_po_id` + `source_return_id` otomatis, notifikasi ke divisi PUR. Resolusi terkunci setelah jadi PO.
3. **Detail PO**: banner dua arah ("PO Pengganti dari PO-X / RETURN-Y") + panel **Riwayat Retur & Penggantian** dengan ringkasan perjalanan qty: Dibeli → Diterima → Lolos QC → Diretur → Diganti → Uang Kembali.

### Kunci penerimaan untuk PO Return

Barang pengganti HANYA masuk lewat PO pengganti:

- `GudangBBController@pembelian` (mode items & PO) + `showPembelianItem`: status Return dikeluarkan dari syarat tombol Terima; baris Return diberi sub-label *"Menunggu Keputusan Supplier"*.
- `PenerimaanDariPoController@create/store`: guard baru — hanya `Sent/InDelivery/Partial` yang boleh menerima (sebelumnya tanpa guard sama sekali); pelanggaran → HTTP 403 dengan pesan jelas.

### Verifikasi

29 test end-to-end PASS (transaksi rollback): over-resolution ditolak · refund parsial + nominal wajib · PO pengganti Draft dengan konversi/harga/PPN akurat dan relasi lengkap · resolusi berkunci setelah jadi PO · render banner dua arah ✓ — plus 4 gate check: tombol Terima hilang untuk Return (items & PO mode), label keputusan muncul, akses langsung create penerimaan ditolak 403 ✓

### Paritas Modul Kemasan (25/08)

Modul retur kemasan (`retur-barang-kemasan`) memakai **tabel yang sama** (`t_retur_barang(_item)`, difilter item PACKAGING), sehingga konsep resolusi berlaku identik:

1. Logika keputusan & PO pengganti diekstrak ke trait `App\Http\Controllers\Concerns\HandlesReturnResolutions` — dipakai bersama `ReturBarangController` dan `ReturBarangKemasanController`.
2. Panel Keputusan Supplier diekstrak ke partial `pages/admin/warehouse/partials/return_resolution_panel.blade.php` (parameter nama route per modul).
3. Routes baru: `warehouse.retur-barang-kemasan.resolutions.store / resolutions.destroy / replacements.store`.
4. Gerbang penerimaan Return dikunci juga di `GudangBKController` (showPembelianItem + items-mode pembelian); guard `PenerimaanDariPoController` sudah mencakup PO kemasan karena controller-nya sama.

Verifikasi kemasan (19 test PASS, rollback): replacement 1,5 kg + refund 1 kg + Rp75.000 pada PO 027 (PACKAGING plastik shrink) → PO pengganti Draft terbentuk dengan item tersalin tanpa salah konversi, relasi lengkap; render panel ok di kedua modul; regresi BB tetap hijau ✓

---

*Dokumen digenerate otomatis dari hasil telusur database & codebase pada 25/08/2026.*
