# Nama Produk di Items — PO In & Tracking Notification

---

## A. CREATE PO — Input `Product / Description`

### Tampilan
Select2 dengan `tags: true` — user bisa **pilih produk** atau **ketik manual**.

### Sumber Data Dropdown
AJAX ke `get-products-by-customer?customer_id=X` → return JSON:

```json
{
  "id": 123,
  "text": "BLT Beautynature Body Lotion (NA18250900285)",
  "brand_id": 5,
  "variants": [{"netto": 20, "uom_id": 3, "uom_symbol": "ml"}],
  "formula_id": 42,
  "formula_text": "LCA/0151/02A/210526 - Beautynature Body Lotion"
}
```

Logika `text` di controller (`PurchaseOrderController.php:918-965`):
```
product->name ADA?
  YES → displayName = product->name                     (m_products)
  NO  → product->formulation->bpomProducts[0]->product_name  (t_bpom_product)
         ?? product->formulation->product_name               (t_formula)
         ?? '-'

text = brand->brand_name + ' ' + displayName + (no_bpom)
```

### Penyimpanan di `store()` (`PurchaseOrderController.php:457-467`)

```
item['product_or_description'] ADA?
  ├─ is_numeric? → product_id = value, description = null
  └─ not numeric → product_id = null, description = value
```

| Input User | Yang Tersimpan |
|---|---|
| Pilih produk dari dropdown | `product_id` = ID produk, `description` = null |
| Ketik teks bebas | `product_id` = null, `description` = teks |

### Validasi (Create/Update)

| Field | Aturan | File |
|---|---|---|
| `items` | `required\|array\|min:1` | Controller |
| `items.*.qty` | `required\|numeric\|min:0.01` | Controller |
| `items.*.price_per_qty` | `required` | Controller |
| `items.*.product_or_description` | **TIDAK DIVALIDASI** — numeric atau string bebas, tanpa `exists` check | Controller |

---

## B. SHOW PO (DETAIL) — Tampilan Nama Produk

### Resolve (`show.blade.php`)

```
item->product ADA?
  │
  ├─ YES → product->status == 'Proses BPOM' ATAU product->name KOSONG?
  │         YES → prodName = product->formulation->product_name   (t_formula)
  │                 ?? product->name                              (m_products)
  │                 ?? '-'
  │         NO  → prodName = product->name                        (m_products)
  │
  │         Tampilkan: UPPER(brand->brand_name) + ' ' + prodName
  │                    + no_bpom + formula_no
  │
  └─ NO → category SERVICE/LEGAL? → item->description
           category FG/BULK? → '-'
           lainnya → item->description ?? '-'
```

---

## C. INDEX PRODUK (`/portal/products`) — DataTables

### Resolve di `ProductController@index` (server-side DataTables)

```
$displayName = '-'

formulation ADA?
  ├─ YES → bpomProducts[0]->product_name ADA?   ← PRIORITAS 1
  │         YES → displayName = bpom product_name    (t_bpom_product)
  │         NO  → formulation->product_name ADA? ← PRIORITAS 2
  │                YES → displayName = formula product_name  (t_formula)
  │
  └─ NO  → product->name ADA?                   ← PRIORITAS 3
            YES → displayName = product name         (m_products)

Tampilkan: <strong>{displayName}</strong> + sku_code + category_name
```

---

## D. TRACKING NOTIFICATION (`/portal/registration/tracking-notification`)

**Data source:** `PurchaseOrderItem` — khusus PO dengan category code `LEGAL` dan status bukan `DRAFT_PO`.

### Filter data (hanya yang tampil):
```
purchaseOrder->category->code == 'LEGAL'
purchaseOrder->statusOrder->code != 'DRAFT_PO'
```

### Resolve Nama Produk di `formula_info` column (`TrackingNotificationController@index`)

```
CARI BPOM PRODUCT NAME:
  formula_id ADA dan formula ADA?
    YES → JOIN t_bpom_product + t_bpom + m_brand
           → ambil brand_name + product_name (Penamaan BPOM)
    NO  → brandName fallback dari purchaseOrder->brand->brand_name


RESOLVE NAMA PRODUK:
  item->product_id ADA DAN product ADA?
    ├─ product->status == 'Proses BPOM' ATAU product->name KOSONG?
    │   YES → prodName = formula->product_name        (t_formula)
    │           ?? product->name                       (m_products)
    │           ?? '-'
    │   NO  → prodName = product->name                 (m_products)
    │
    └─ Tampilkan: formula_no + prodName + (Penamaan BPOM jika ada)

  item->product_id TIDAK ADA?
    └─ item->description ADA? → prodName = description  (free text)
       └─ TIDAK → prodName = '-'

Brand name yang ditampilkan:
  Prioritas 1 → dari BPOM (t_bpom → m_brand)
  Prioritas 2 → dari purchaseOrder->brand->brand_name
```

### Tampilan HTML:
```
<formula_no>
<prodName>
(Penamaan BPOM: brandName + productName)     ← jika ada data BPOM
```

### Validasi di Tracking Notification

| Method | Field | Aturan |
|---|---|---|
| `updateStatus()` | `item_id` | `required\|exists:t_purchase_orders_items,id` |
| | `status_notif` | `required\|string` |
| `updateDetail()` | `manufacture_id` | `nullable\|exists:m_company,id` |
| | `status_notif` | `required\|string` |
| | `na_number` | `nullable\|string\|max:100` |
| | `no_halal` | `nullable\|string\|max:100` |
| | `no_kemenkes` | `nullable\|string\|max:100` |
| | `status_pembayaran` | `nullable\|in:sudah,belum` |
| | `status_harga` | `nullable\|in:acc,belum` |
| | `notes` | `nullable\|string` |

---

## E. PERBEDAAN PRIORITAS NAMA PRODUK PER HALAMAN

| Halaman | Prioritas 1 | Prioritas 2 | Prioritas 3 |
|---|---|---|---|
| **Index Produk** `/portal/products` | `bpomProducts[0]->product_name` | `formulation->product_name` | `product->name` |
| **Create PO** (dropdown) | `product->name` | `bpomProducts[0]->product_name` | `formulation->product_name` |
| **Detail PO** `/purchase-orders-in/{id}` | `product->name` (jika final) | `formulation->product_name` (jika Proses BPOM) | `item->description` |
| **Tracking Notification** | `product->name` (jika final) | `formulation->product_name` (jika Proses BPOM) | `item->description` |
| Tracking Notification **brand** | BPOM brand (`t_bpom → m_brand`) | PO brand (`purchaseOrder->brand`) | - |
