# 📊 Trace Lengkap: Asal-Usul **Qty PO** di Invoice Create

## 🎯 Ringkasan
**Qty PO** ditampilkan di tabel invoice adalah **quantity dari PO item** yang diambil dari database table `t_purchase_orders_items` → kolom `qty`.

---

## 📍 1. SUMBER DATA UTAMA

### Database Table: `t_purchase_orders_items`

```sql
CREATE TABLE t_purchase_orders_items (
  id INT PRIMARY KEY AUTO_INCREMENT,
  purchase_orders_id INT,
  ...
  qty DECIMAL(5,3),              -- ⭐ INI ADALAH QTY PO
  netto DECIMAL(5,3),            -- Bobot bersih produk
  price_per_qty DECIMAL(10,2),   -- Harga per satuan
  ...
);
```

**Kolom penting:**
- `qty` — Quantity PO (jumlah item di Purchase Order)
- `netto` — Bobot/berat produk (dari master ingredient/packaging)
- `price_per_qty` — Harga satuan

---

## 🔄 2. ALUR DATA: DARI PO KE INVOICE CREATE

```
┌─────────────────────────────────────────────────────────────────┐
│                   USER MEMBUKA HALAMAN CREATE INVOICE           │
└──────────────────────────┬──────────────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────────────┐
│ VIEW: pages/admin/finance/invoices/create.blade.php             │
│                                                                 │
│ - Render awal (Blade): @if($po) @foreach($po->items as $item)   │
│   - Ambil data dari Blade variable $po (passed dari controller) │
│   - Qty ditampilkan di kolom "Qty PO" (read-only)              │
│   - Qty Invoice diisi dari qty PO (default value, bisa diubah) │
└──────────────────────────┬──────────────────────────────────────┘
                           │
      ┌────────────────────┴────────────────────┐
      │ ADA KONDISI LAIN                        │
      ▼                                         ▼
   PO null (default)                 PO ada (pre-load)
   - Tabel kosong                     - Tabel sudah terisi
   - Siap untuk AJAX                  - Siap untuk AJAX
                                      
                           │
                           ▼ (User ubah dropdown PO)
┌─────────────────────────────────────────────────────────────────┐
│ JAVASCRIPT EVENT: $('#select-po').on('change')                  │
│                                                                 │
│ $.get("{{ url('portal/purchase-orders-in') }}/" + poId)         │
└──────────────────────────┬──────────────────────────────────────┘
                           │
      ┌────────────────────┴────────────────────┐
      │                                         │
      ▼                                         ▼
   HTTP GET                              HTTP Response
   /portal/purchase-orders-in/{poId}      ← JSON dengan items
      │                                         ▲
      │ (server-side route)                     │
      ▼                                         │
┌─────────────────────────────────────────────────────────────────┐
│ ROUTE: routes/web.php                                           │
│                                                                 │
│ Route::resource('/', PurchaseOrderController::class)            │
│        └── Automatic routing untuk:                             │
│            GET /portal/purchase-orders-in/{id}                  │
│               ├── Route akan match resource route "show"        │
│               └── Call: PurchaseOrderController@show($id)       │
└──────────────────────────┬──────────────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────────────┐
│ CONTROLLER: app/Http/Controllers/Admin/Finance/                │
│             PurchaseOrderController::show($id)                  │
│                                                                 │
│ 1. Query PurchaseOrder dengan eager-load relasi:               │
│    $with = [                                                   │
│        'items.product.brand',                                  │
│        'items.formula',                                        │
│        'items.uom',                                            │
│        'items.ingredient',                                     │
│        'items.packaging',                                      │
│        'items.brand',                                          │
│        ... (11+ relations)                                     │
│    ];                                                          │
│    $po = PurchaseOrder::with($with)->findOrFail($id);         │
│                                                                 │
│ 2. If JSON Request (AJAX):                                     │
│    - Convert PO + items ke JSON: $po->toArray()               │
│    - Tambah proformas & total_dp_paid                         │
│    - return response()->json($json)  ← JSON RESPONSE           │
│                                                                 │
│ 3. If HTML Request:                                            │
│    - Render detail page (tidak penting untuk invoice create)   │
└──────────────────────────┬──────────────────────────────────────┘
                           │
                           ▼ (JSON Response berisi items[])
┌─────────────────────────────────────────────────────────────────┐
│ JSON RESPONSE DARI SERVER:                                      │
│                                                                 │
│ {                                                              │
│   "id": 1,                                                      │
│   "po_number": "PO-2024-001",                                   │
│   "supplier": { ... },                                          │
│   "customer": { ... },                                          │
│   "items": [                                                    │
│     {                                                           │
│       "id": 10,                                                 │
│       "qty": 10,                     ◄── QTY PO (dari DB!)     │
│       "netto": 1000,                                            │
│       "uom": { "symbol": "kg" },                                │
│       "price_per_qty": 50000,                                   │
│       "description": "Bahan Baku",                              │
│       "ingredient": {                                           │
│         "ingredient_name": "Hydrosal Salcool-1"                │
│       },                                                        │
│       "brand": {                                                │
│         "brand_name": "ROLIN"                                   │
│       },                                                        │
│       "formula": {                                              │
│         "formula_no": "F-2024-001"                              │
│       }                                                         │
│     },                                                          │
│     { ... item ke-2, 3, dst ... }                             │
│   ],                                                            │
│   "proformas": [ ... ],                                         │
│   "total_dp_paid": 0                                            │
│ }                                                              │
└──────────────────────────┬──────────────────────────────────────┘
                           │
                           ▼ (AJAX success handler)
┌─────────────────────────────────────────────────────────────────┐
│ JAVASCRIPT: .then(function(res) { ... })                       │
│                                                                 │
│ res.items.forEach(function(item) {                             │
│   var qty = parseFloat(item.qty) || 0;    ◄── QTY PO from res  │
│   var prodName = item.ingredient?.ingredient_name || ...       │
│   var label = descText + ' - ' + brand + ' ' + prodName        │
│                                                                 │
│   // Build table row HTML dengan data dari response:           │
│   $('#items-body').append(                                     │
│     '<tr>' +                                                   │
│       '<td> ... label ... </td>' +                             │
│       '<td class="text-center">' + netto + ' ' + uom + '</td>' +│
│       '<td class="text-right">' + fmtNum(qty) + '</td>' +      │
│       '<td><input name="items[N][qty]" value="'+qty+'" .../>' +│
│       '<td><input name="items[N][price]" value="'+price+'"/>' +│
│       '<td><input name="items[N][subtotal]" readonly/></td>' + │
│       '<td><button class="btn-remove-row"></button></td>' +   │
│     '</tr>'                                                    │
│   );                                                           │
│   rowIdx++;                                                    │
│ });                                                            │
│                                                                 │
│ calculateAll();  ◄── Hitung Subtotal, Grand Total, etc        │
└──────────────────────────┬──────────────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────────────┐
│ TABEL INVOICE TERLIHAT DI HALAMAN:                              │
│                                                                 │
│  Rincian Item / Deskripsi     │ Netto │ Qty PO │ Qty Invoice   │
│  ─────────────────────────────┼───────┼────────┼───────────────│
│  Bahan Baku - ROLIN Hydrosal  │   -   │   10   │ [input=10]    │
│  Salcool-1                    │       │        │               │
│  Formula: F-2024-001          │       │        │               │
└─────────────────────────────────────────────────────────────────┘
   ▲                                      ▲          ▲
   │                                      │          └── Default dari qty PO
   │                                      └── QTY PO dari item.qty
   └── Gabung: description + brand + product_name
```

---

## 🔍 3. DETAIL KOLOM DI TABEL

| Kolom | Sumber Data | Tipe | Catatan |
|-------|-------------|------|---------|
| **Item / Deskripsi** | `item.description` + `item.brand.brand_name` + `item.ingredient/product.name` | Read-only text | Gabungan: "[Deskripsi] - [BRAND Produk]" |
| **Netto** | `item.netto` + `item.uom.symbol` | Read-only text | Bobot bersih dari master ingredient/packaging |
| **Qty PO** | `item.qty` (dari DB) | Read-only text | ⭐ **QTY PO DITAMPILKAN DI SINI** |
| **Qty Invoice** | `<input name="items[N][qty]">` pre-fill `item.qty` | Input number | User bisa ubah (untuk partial invoice) |
| **Harga/Satuan** | `<input name="items[N][price]">` pre-fill `item.price_per_qty` | Input number | User bisa ubah jika ada perubahan harga |
| **Subtotal** | Auto-calculated: `Qty Invoice × Harga/Satuan` | Read-only text | Update real-time saat user ubah qty atau harga |

---

## 📋 4. FLOW RENDER AWAL (BLADE)

Saat halaman pertama kali di-render (dengan PO pre-selected):

```blade
@if($po)
  @foreach($po->items as $idx => $item)
    <tr>
      <td>
        <strong>{{ $label }}</strong>
        @if($item->formula)
          <br><small><i class="fa fa-flask"></i> {{ $item->formula->formula_no }}</small>
        @endif
      </td>
      <td class="text-center">
        {{ $item->netto ? number_format($item->netto,2,',','.') : '-' }}
        @if($item->uom)<small>{{ $item->uom->symbol }}</small>@endif
      </td>
      <td class="text-right">
        {{ rtrim(rtrim(number_format((float) $item->qty, 3, ',', '.'), '0'), ',') }}
        ◄── QTY PO ditampilkan di sini
      </td>
      <td>
        <input type="number" 
               name="items[{{ $idx }}][qty]" 
               class="form-control input-sm item-qty" 
               value="{{ $item->qty }}"  ◄── Pre-fill dari qty PO
               step="any" 
               min="0" 
               required>
      </td>
      <td>
        <input type="number" 
               name="items[{{ $idx }}][price]" 
               class="form-control input-sm item-price" 
               value="{{ $item->price_per_qty ?? 0 }}" 
               step="any" 
               required>
      </td>
      <td>
        <input type="text" 
               class="form-control input-sm item-subtotal" 
               readonly>
      </td>
      <td>
        <button type="button" class="btn btn-danger btn-xs btn-remove-row">
          <i class="fa fa-trash"></i>
        </button>
      </td>
    </tr>
  @endforeach
@endif
```

---

## 💾 5. SAAT SUBMIT FORM

User mengisi/ubah qty invoice dan harga, lalu submit form → data terkirim:

```javascript
// Form submission via POST
var formData = {
  items[0][description]: "Bahan Baku - ROLIN Hydrosal Salcool-1",
  items[0][netto]: "1000",
  items[0][qty]: 10,              // ← Qty Invoice (user input/default)
  items[0][price]: 50000,         // ← Harga/Satuan (user input)
  
  items[1][description]: "...",
  items[1][netto]: "...",
  items[1][qty]: ...,
  items[1][price]: ...,
  
  discount_mode: "nominal",
  discount_amount: "50000",
  ppn_mode: "ppn",
  is_pph23: "0",
  invoice_no: "PI/ROLIN/PPN/2024-001",
  invoice_date: "2024-12-01",
  due_date: "2024-12-31",
  bank_account_id: "1",
  type: "PROFORMA",
  ...
}

// POST ke: /portal/invoices/generate-from-po/{poId}
// Menyimpan ke t_invoices + t_invoice_items
```

---

## 🎯 KESIMPULAN

**Qty PO** berasal dari:
1. **Source:** Database table `t_purchase_orders_items.qty`
2. **Diambil via:** PurchaseOrderController@show() (AJAX)
3. **Dikirim sebagai:** JSON response `res.items[N].qty`
4. **Ditampilkan di:** Kolom **"Qty PO"** (read-only, format Rupiah/angka)
5. **Digunakan sebagai:** Default value input **"Qty Invoice"** (bisa diubah user)
6. **Kalkulasi:** `Subtotal = Qty Invoice × Harga/Satuan`

---

## 📂 File-File Terkait

- **Model:** `app/Models/PurchaseOrderItem.php`
  - Property: `qty` (cast: decimal:3)
  - Relasi: `purchaseOrder()`, `ingredient()`, `packaging()`, `formula()`, `brand()`, `uom()`

- **Controller:** `app/Http/Controllers/Admin/Finance/PurchaseOrderController.php`
  - Method: `show($id)` — Return JSON PO dengan items untuk AJAX

- **View:** `resources/views/pages/admin/finance/invoices/create.blade.php`
  - Blade render awal (dengan PO pre-load)
  - JavaScript untuk AJAX & dynamic row creation

- **Route:** `routes/web.php`
  - Resource route: `GET /portal/purchase-orders-in/{id}` → `PurchaseOrderController@show()`

---

## 🔗 Database Diagram (Simplified)

```
┌──────────────────────────┐
│   t_purchase_orders      │
│  ──────────────────────  │
│  id (PK)                 │
│  po_number               │
│  supplier_id (FK)        │
│  customer_id (FK)        │
│  po_date                 │
│  grand_total             │
│  ...                     │
└──────────────┬───────────┘
               │ 1
               │
               │ N
        ┌──────┴──────────────────┐
        │                         │
        ▼                         ▼
┌──────────────────────────┐  ┌──────────────────────────┐
│ t_purchase_orders_items  │  │ t_invoices               │
│ ──────────────────────── │  │ ──────────────────────── │
│ id (PK)                  │  │ id (PK)                  │
│ purchase_orders_id (FK)  │  │ po_id (FK)               │
│ product_id (FK)          │  │ invoice_no               │
│ item_type                │  │ type (PROFORMA/FINAL)    │
│ item_id (FK)             │  │ grand_total              │
│ qty ◄── ITEM QTY         │  │ ...                      │
│ netto                    │  │                          │
│ price_per_qty            │  │                          │
│ ...                      │  │                          │
└──────────────────────────┘  └──────────────┬───────────┘
                                             │ 1
                                             │
                                             │ N
                                      ┌──────┴──────────────┐
                                      │                    │
                                      ▼                    ▼
                              ┌──────────────────────┐  ┌──────────────┐
                              │ t_invoice_items      │  │ t_payment_logs
                              │ ──────────────────── │  │ ──────────────
                              │ id (PK)              │  │ id (PK)
                              │ invoice_id (FK)      │  │ invoice_id(FK)
                              │ description          │  │ amount_paid
                              │ qty (dari input user) │  │ verified_at
                              │ price                │  │ ...
                              │ subtotal             │  │
                              └──────────────────────┘  └──────────────┘
```

---

## 🚀 QUICK REFERENCE

**Untuk trace data:**
1. **User pilih PO** → Trigger `$('#select-po').on('change')`
2. **AJAX GET** → `/portal/purchase-orders-in/{poId}`
3. **Server Query** → `PurchaseOrder::with(['items.brand', ...]).findOrFail($id)`
4. **Response JSON** → `{ items: [ { qty: 10, netto: 1000, ... }, ... ] }`
5. **JavaScript render** → Loop `res.items`, build table rows
6. **Tabel render** → Qty PO terlihat di kolom "Qty PO", input "Qty Invoice" pre-filled dengan qty PO
7. **User ubah qty/harga** → `calculateAll()` trigger, update subtotal
8. **Submit form** → POST data ke `/portal/invoices/generate-from-po/{poId}`
