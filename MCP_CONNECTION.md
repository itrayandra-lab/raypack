# Panduan Koneksi MCP ERP

Dokumen ini menjelaskan cara menghubungkan aplikasi AI/MCP client (contoh: OpenCode) ke **Global ERP Server** milik ERP.

Server ini bersifat **read-only** dan menyediakan data R&D: formula, spesifikasi formula, prosedur, verifikasi formulasi, expired product, stability test (termasuk lampiran/foto), request pending, sample request, serta master data ERP: company, divisi, karyawan, user, supplier, ingredient, product (termasuk monitoring product), kategori produk, customer, customer contact, brand, dan stok gudang bahan baku/bahan pengemas (batch, pembelian, pengeluaran, serta status stok per item). Setiap modul mengikuti permission ERP user yang login. Data formula **tidak difilter berdasarkan company**; data sample request dan CRM dibatasi berdasarkan company user.

> Ganti `https://erp.example.com` pada contoh di bawah dengan URL ERP yang diberikan admin.
> Untuk development lokal, URL yang dipakai saat ini adalah `https://erp_new_latest.test`. URL `.test` hanya bisa diakses dari mesin/hosts yang sesuai.

---

## 1. Ringkasan

| Item | Nilai |
|---|---|
| MCP endpoint | `https://erp.example.com/mcp` |
| Metode | `POST` (JSON-RPC 2.0) |
| Autentikasi | OAuth 2.0 Authorization Code + PKCE (S256) |
| Scope | `mcp:use` |
| Registrasi client | Dynamic Client Registration (DCR), otomatis untuk client yang mendukung |
| Token access | 8 jam |
| Refresh token | 30 hari |
| Rate limit MCP | 30 request/menit per IP |
| Rate limit registrasi | 10 request/menit per IP |
| Format data | JSON |
| Akses tulis | Tidak ada (read-only) |

Endpoint metadata:

- Authorization server: `https://erp.example.com/.well-known/oauth-authorization-server`
- Protected resource: `https://erp.example.com/.well-known/oauth-protected-resource/mcp`

---

## 2. Siapa yang bisa memakai

User harus:

1. Memiliki akun ERP yang **aktif**.
2. Bisa login ke ERP melalui browser.
3. Memiliki minimal satu akses modul berikut:
   - Formula: permission `view formulas` **dan** minimal salah satu permission status:
     - `view formulas draft`
     - `view formulas checking`
     - `view formulas release`
     - `view formulas all status` (melihat semua status)
   - `view formula specifications` untuk spesifikasi formula
   - `view procedures` untuk prosedur
   - `view formulation verification` untuk verifikasi formulasi
   - `view rnd expired products` untuk expired product
   - `view stability` untuk stability test
   - `view pending requests` untuk request pending
   - Sample request: `monitoring all sample requests`, atau `view rnd sample requests`, atau `view marketing sample requests`
   - Warehouse bahan baku: `wh-ing.stock.view`, `wh-ing.purchase.view`, atau `wh-ing.stock.release`
   - Warehouse bahan pengemas: `wh-bk.stock.view`, `wh-bk.purchase.view`, atau `wh-bk.stock.release`

   Permission `monitoring formulas` (akses Monitoring RND) otomatis memberi akses formula untuk semua status.
4. Menyetujui halaman consent OAuth saat aplikasi meminta akses.

Role `Super Admin` dan `IT Raycorp` otomatis memiliki semua ability melalui konfigurasi ERP.

Jika user tidak memiliki akses ke suatu modul, koneksi OAuth tetap bisa berhasil tetapi tool modul tersebut tidak didaftarkan. Tool yang tetap dipanggil akan mengembalikan error permission.

---

## 3. Tool yang tersedia

| Tool | Permission | Parameter | Fungsi |
|---|---|---|---|
| `whoami` | Login | Tidak ada | Menampilkan user, role, permission, akses formula, dan akses modul |
| `get_mcp_tool_catalog` | Login | `search` | Mengembalikan katalog lengkap semua tool MCP yang tersedia, dikelompokkan per kategori, dengan nama tool, deskripsi, dan parameter utama. Gunakan ini untuk menemukan nama tool yang benar sebelum memanggil tool data (bagi klien yang hanya menampilkan 100 tool teratas). |
| `formulas` | Formula (default) / `view formula specifications` untuk `section=detail` | `section`, `formula_id`, `formula_detail_id`, `search`, `product_name`, `brand_name`, `customer_name`, `sales_name`, `sales_code`, `formulator_name`, `operator_name`, `creator_name`, `updater_name`, `name_match`, `status`, `count_only`, `group_by`, `count_by`, `page`, `per_page`, dan filter lain | Tool tunggal formula: daftar, detail satu formula + komposisi, hitung total/agregat, serta daftar/detail baris komposisi. Punya filter nama terpisah untuk produk, brand, customer, Sales/Marketing (nama/kode company via `sales_id`), formulator, operator, creator, dan updater. Prosedur hanya disertakan jika user punya `view procedures` |
| `list_formula_specifications` | `view formula specifications` | `search`, `specification_status`, `page`, `per_page` | Menampilkan formula release beserta status spesifikasinya |
| `get_formula_specification` | `view formula specifications` | `specification_id` | Menampilkan detail satu spesifikasi formula |
| `list_procedures` | `view procedures` | `search`, `page`, `per_page` | Menampilkan formula yang memiliki prosedur |
| `get_procedure` | `view procedures` | `formula_id` | Menampilkan langkah prosedur satu formula |
| `list_formulation_verifications` | `view formulation verification` | `search`, `status`, `page`, `per_page` | Menampilkan item PO finished good yang perlu verifikasi formulasi |
| `get_formulation_verification` | `view formulation verification` | `item_id` | Menampilkan detail item PO dan riwayat verifikasi |
| `list_expired_products` | `view rnd expired products` | `search`, `filter`, `page`, `per_page` | Menampilkan batch produksi dan expired date |
| `list_stability_headers` | `view stability` | `search`, `is_import`, `overall_status`, `formula_id`, `request_id`, `page`, `per_page` | Menampilkan header stability test beserta jumlah observasi dan lampiran |
| `list_stability_files` | `view stability` | `search`, `stability_id`, `point_type_weeks`, `is_image`, `print_visible`, `has_share_link`, `page`, `per_page` | Menampilkan lampiran/foto stability test, minggu, titik observasi, uploader, dan URL file |
| `get_stability_header` | `view stability` | `stability_id` | Menampilkan header, relasi formula/request, titik observasi, minggu, lampiran/foto, status share link, dan signoff |
| `list_pending_formula_requests` | `view pending requests` | `search`, `page`, `per_page` | Menampilkan sample request release yang belum memiliki formula |
| `sample_requests` | Sample request | `sample_request_id`, `group_by`, `count_only`, `status_filter`, `search`, `request_prefix`, `customer_filter`, `customer`, `brand_filter`, `brand`, `category_filter`, `category`, `creator_filter`, `creator`, `product`, `type_request`, `request_source`, `date_from`, `date_to`, `year`, `month`, `is_innovation`, `request_type`, `sales_pic`, `sales_pic_filter`, `has_formula`, `delivery_status`, `feedback_status`, `tracking`, `include`, `field`, `value`, `field_match`, `sort_by`, `sort_dir`, `count_limit`, `include_zero_months`, `page`, `per_page` | Tool tunggal sample request: daftar, detail, hitung total, agregat/grafik per bulan/status/customer/brand/kategori/pembuat/produk, tracking (progress + formula, delivery, feedback, product approval, BPOM), serta filter by creator/product/category/tanggal/prefix, sales PIC, RND/non-RND/inovasi, has_formula, delivery_status, feedback_status. `status_filter=pending` berarti Menunggu Review / Sedang Ditinjau |
| `sample_deliveries` | `view delivery notes` atau `view delivery monitoring` | `section`, `sample_delivery_id`, `sample_delivery_item_id`, `sj_no`, `q`, `search`, `customer_id`, `sender_id`, `status_delivery`, `delivery_date_from`, `delivery_date_to`, `formula_id`, `unit_id`, `status_item`, `is_approved`, `date_from`, `date_to`, `group_by`, `count_only`, `count_limit`, `page`, `per_page` | Tool tunggal **Surat Jalan Sampel** (`t_sample_delivery`): daftar/detail header beserta item, daftar/detail item, COUNT SQL, dan agregat. Menggantikan `list_sample_deliveries` dan `list_sample_delivery_items`. Bukan `delivery_notes` (Surat Jalan PO) |
| `delivery_notes` | `view delivery notes` | `section`, `delivery_note_id`, `delivery_note_item_id`, `delivery_note_signoff_id`, `id`, `sj_no`, `order_number`, `company_id`, `customer_id`, `po_id`, `status`, `category_code`, `delivery_date_from`, `delivery_date_to`, `item_type`, `product_id`, `batch_no`, `role`, `sign_status`, `sign_method`, `signed_by`, `has_photo`, `payment_status`, `has_invoice`, `po_date_from`, `po_date_to`, `po_number`, `supplier_id`, `department_id`, `q`, `name`, `search`, `group_by`, `count_by`, `count_only`, `count_limit`, `page`, `per_page` | Tool tunggal **Surat Jalan PO** (`t_delivery_note`): `section=header` = daftar/detail delivery note + company/customer/PO/item/signoff; `section=item` = item delivery note; `section=signoff` = riwayat tanda tangan; `section=tracking` = lacak SJ → PO → invoice per PO (`payment_status=belum_lunas` untuk "PO sudah dikirim tapi belum lunas"). COUNT SQL + GROUP BY per section. Menggantikan `list_delivery_notes`, `get_delivery_note`, `list_delivery_note_items`, dan `list_delivery_note_signoffs`. Beda dengan `sample_deliveries` (SJ Sampel) |
| `management_prices` | `view raw prices` / `view hpp calculations` / `view quotations` / `manage costing parameters` sesuai section | `section`, `price_id`, `context`, `context_type`, `context_id`, `status`, `parent_id`, `currency_code`, `name`, `product_name`, `brand_name`, `supplier_name`, `ingredient_name`, `package_name`, `name_match`, `hpp_calculation_id`, `hpp_no`, `formula_number`, `formula_id`, `customer_id`, `is_locked`, `creator_id`, `date_from`, `date_to`, `quotation_id`, `quotation_no`, `company_id`, `approver_id`, `parameter_id`, `code`, `parameter_type`, `application_stage`, `is_active`, `effective_from`, `effective_to`, `q`, `search`, `group_by`, `count_only`, `count_limit`, `page`, `per_page` | Tool tunggal **Manajemen Biaya & Harga**: `section=price` (Harga Produk/raw prices + MOQ, menggantikan `list_prices`/`get_price`), `section=hpp` (Perhitungan HPP + rincian), `section=quotation` (Quotation + item + catatan), `section=parameter` (Parameter Biaya). Semua section punya list, detail per ID, COUNT SQL, dan agregat |
| `purchase_orders` | `view purchase orders in`; `section=finance` juga butuh `view purchase order prices` | `section`, `report`, `as_of_date`, `date_from`, `date_to`, `period`, `overdue_days`, `department_id`, `purchase_order_id`, `po_number`, `order_number`, `customer_id`, `supplier_id`, `brand_id`, `po_source`, `po_category`, `status_order_id`, `status`, `is_locked`, `is_import`, `po_date_from`, `po_date_to`, `purchase_order_item_id`, `purchase_orders_id`, `product_id`, `item_type`, `formula_id`, `status_notif`, `status_verif`, `status_harga`, `status_pembayaran`, `status_po_ingredient`, `status_po_packaging`, `is_scaleup`, `q`, `search`, `group_by`, `count_only`, `count_limit`, `page`, `per_page` | Tool tunggal **PO Internal / PO In** (`t_purchase_orders`, `type=in`). `section=header` = daftar/detail PO + item/invoice/signoff; `section=item` = daftar/detail item; `section=finance` = 23 laporan penagihan via `report`. Semua agregat dihitung di database. Menggantikan 4 tool PO lama. PO Out sudah dihapus |
| `invoices` | `view purchase order price invoice` | `section`, `report`, `as_of_date`, `date_from`, `date_to`, `period`, `overdue_days`, `check`, `status`, `invoice_id`, `invoice_no`, `po_id`, `po_number`, `customer_id`, `supplier_id`, `department_id`, `company_id`, `bank_account_id`, `type`, `is_ppn`, `is_pph23`, `due_date_from`, `due_date_to`, `invoice_item_id`, `description`, `q`, `search`, `group_by`, `count_only`, `count_limit`, `page`, `per_page` | Tool tunggal **Invoice** (`t_invoices`). `section=header` = daftar/detail invoice + PO/customer/supplier/company/bank/item/riwayat pembayaran; `section=item` = item invoice; `section=finance` = 20 laporan invoice via `report`. Customer/supplier diturunkan dari PO, tanggal invoice = `created_at`, status dan nominal PPN dihitung di database. Menggantikan `list_invoices`, `get_invoice`, `list_invoice_items`, dan `get_invoice_item` |
| `list_companies` | `view companies` | `id`, `name`, `q`, `page`, `per_page` | Menampilkan daftar company (read-only) |
| `list_divisions` | `view divisions` | `id`, `name`, `q`, `page`, `per_page` | Menampilkan daftar divisi beserta jumlah karyawan |
| `list_employees` | `view employees` | `id`, `name`, `q`, `division_id`, `company_id`, `status`, `page`, `per_page` | Menampilkan daftar karyawan tanpa data sensitif |
| `get_employee` | `view employees` | `employee_record_id` | Menampilkan detail satu karyawan dan akun user-nya |
| `list_users` | `view users` | `id`, `name`, `q`, `is_active`, `role`, `employee_id`, `page`, `per_page` | Menampilkan daftar akun user |
| `get_user` | `view users` | `user_id` | Menampilkan detail akun user, role, dan akses company |
| `list_suppliers` | `view suppliers` | `id`, `name`, `q`, `status`, `supplier_type_id`, `page`, `per_page` | Menampilkan daftar supplier tanpa rekening bank |
| `list_ingredient_masters` | `view ingredient master` | `id`, `name`, `q`, `function_id`, `dosage_form`, `page`, `per_page` | Menampilkan daftar bahan baku master beserta jumlah INCI/bahan teknis |
| `get_ingredient_master` | `view ingredient master` | `ingredient_master_id` | Menampilkan detail bahan baku master, fungsi, dan maksimal 100 INCI |
| `list_ingredient_functions` | `view ingredient functions` | `id`, `name`, `q`, `page`, `per_page` | Menampilkan daftar fungsi bahan |
| `list_ingredients_technical` | `view ingredients technical` | `id`, `name`, `q`, `supplier_id`, `ingredient_master_id`, `halal_status`, `type_stock`, `status`, `page`, `per_page` | Menampilkan daftar bahan teknis; path file diganti flag |
| `get_ingredient_technical` | `view ingredients technical` | `ingredient_technical_id` | Menampilkan detail satu bahan teknis; path file diganti flag |
| `list_ingredient_inci_maps` | `view ingredient master` | `id`, `name`, `q`, `ingredient_master_id`, `function_id`, `page`, `per_page` | Menampilkan daftar pemetaan nama INCI |
| `list_products` | `view products` | `id`, `name`, `q`, `brand_id`, `category_id`, `formulation_id`, `status`, `state`, `page`, `per_page` | Menampilkan daftar product; path lampiran diganti flag |
| `get_product` | `view products` | `product_id` | Menampilkan detail product, brand/customer, kategori, formula, legalitas, dan varian |
| `get_product_monitoring` | `view products` | `product_id`, `section`, `history_limit` | Menampilkan data halaman monitoring product: overview, sample request, formulasi, spesifikasi, prosedur, approval, BPOM, halal, kemenkes, delivery, dan PO |
| `list_product_categories` | `view product categories` | `id`, `name`, `q`, `parent_id`, `page`, `per_page` | Menampilkan daftar kategori produk beserta jumlah product/anak |
| `get_product_category` | `view product categories` | `product_category_id` | Menampilkan detail kategori, parent, anak, dan jumlah product |
| `list_customers` | `view customers` | `id`, `name`, `q`, `sales_pic_id`, `page`, `per_page` | Menampilkan daftar customer tanpa rekening bank |
| `get_customer` | `view customers` | `customer_id` | Menampilkan detail customer, alamat, contact, dan brand |
| `list_customer_contacts` | `view customer contacts` | `id`, `name`, `q`, `customer_id`, `page`, `per_page` | Menampilkan daftar contact customer |
| `get_customer_contact` | `view customer contacts` | `customer_contact_id` | Menampilkan detail contact, customer, dan brand terkait |
| `list_brands` | `view brands` | `id`, `name`, `q`, `customer_id`, `page`, `per_page` | Menampilkan daftar brand beserta jumlah customer/contact |
| `get_brand` | `view brands` | `brand_id` | Menampilkan detail brand, customer pemilik, customer terkait, contact, dan jumlah product |

### Contoh pemakaian `sample_requests`

| Kebutuhan | Arguments |
|---|---|
| Total sample request MYK tahun 2026 | `{ "request_prefix": "MYK", "year": 2026, "group_by": "total" }` |
| Grafik per bulan (12 bulan, bulan kosong tetap muncul) | `{ "request_prefix": "MYK", "year": 2026, "group_by": "month" }` |
| Sample request yang masih ditinjau | `{ "status_filter": "pending", "per_page": 25 }` |
| Sample request MYKLON yang dibuat Raisya | `{ "request_prefix": "MYK", "creator": "raisa" }` |
| Filter produk dan kategori | `{ "product": "serum", "category": "serum" }` |
| Hitung per status | `{ "group_by": "status", "request_prefix": "MYK" }` |
| Hitung per pembuat | `{ "group_by": "creator", "year": 2026 }` |
| Filter tanggal | `{ "date_from": "2026-01-01", "date_to": "2026-01-31" }` |
| Filter field lain (mis. benchmark) | `{ "field": "benchmark", "value": "aventus", "field_match": "contains" }` |
| Sample request RND + inovasi | `{ "request_type": "rnd" }` / `{ "request_type": "innovation" }` |
| Sample request dari sales PIC | `{ "sales_pic": "siti" }` / `{ "sales_pic_filter": 7 }` |
| Sample request sudah/belum ada formula | `{ "has_formula": true }` / `{ "has_formula": false }` |
| Sample request belum ada pengiriman | `{ "delivery_status": "none" }` |
| Sample request yang sudah dikirim | `{ "delivery_status": "sent" }` |
| Sample request yang sudah ada feedback | `{ "feedback_status": "has_feedback" }` |
| Sample request belum ada feedback | `{ "feedback_status": "none" }` |
| Jurnallah Sample Request MYK 2026 per R&D | `{ "request_prefix": "MYK", "request_type": "rnd", "year": 2026, "group_by": "product" }` |

Catatan tracking `sample_requests`:

- `progress` berisi jumlah formula, pengiriman (SJ, tanggal, status), item feedback (ada/pending, `last_feedback_date`), product approval (status, approval_no), dan BPOM (jumlah, latest request date).
- `sections` berisi `formula` (no formula, status, formulator, has_specification/has_procedure/has_product_approval/has_bpom/has_delivery), `delivery` (SJ, tanggal, status, sender, item per formula: qty, feedback_notes, status_item, revisions), `feedback` (notes, feedback_by, revisions), `approval` (approval_no, status, manufacture, signoffs/attachments), dan `bpom` (code, request_date, brand, products).
- Section yang tidak diizinkan muncul sebagai `{"available": false, "reason": "..."}`. Untuk detail lengkap formula gunakan `formulas` dengan `formula_id` atau `sample_request_id`.

### Tool warehouse

| Tool | Permission | Parameter | Fungsi |
|---|---|---|---|
| `list_raw_material_stocks` | `wh-ing.stock.view` | `id`, `name`, `q`, `item_id`, `supplier_id`, `status_qc`, `item_category`, `item_name`, `source`, `stock_condition`, `stock_threshold`, `date_from`, `date_to`, `include_exhausted`, `page`, `per_page` | Menampilkan batch stok Gudang Bahan Baku beserta nama bahan, supplier, warehouse, UOM, tanggal masuk, expired, qty, status QC, dan referensi PO |
| `list_raw_material_stock_conditions` | `wh-ing.stock.view` | `q`, `item_id`, `condition`, `threshold`, `page`, `per_page`, `count_only` | Menampilkan agregat stok per bahan baku: total available, total reserved, jumlah batch, dan badge kondisi (Habis/Ada Booking/Ready) |
| `list_raw_material_purchases` | `wh-ing.purchase.view` | `id`, `name`, `q`, `procurement_order_id`, `po_number`, `po_status`, `supplier_id`, `item_name`, `receive_status`, `date_from`, `date_to`, `page`, `per_page` | Menampilkan item PO bahan baku: nomor/tanggal/status PO, supplier, qty dipesan/diterima/sisa, UOM, dan status penerimaan |
| `list_raw_material_issues` | `wh-ing.stock.release` | `id`, `name`, `q`, `stock_id`, `supplier_id`, `creator_id`, `item_name`, `product_id`, `date_from`, `date_to`, `page`, `per_page` | Menampilkan pengeluaran bahan baku: batch, nama bahan, supplier, qty keluar, UOM, referensi, tanggal, operator, dan catatan |
| `list_packaging_stocks` | `wh-bk.stock.view` | `id`, `name`, `q`, `item_id`, `supplier_id`, `status_qc`, `item_category`, `item_name`, `source`, `stock_condition`, `stock_threshold`, `date_from`, `date_to`, `include_exhausted`, `page`, `per_page` | Menampilkan batch stok Gudang Bahan Pengemas beserta nama kemasan (brand, produk, kemasan, netto), supplier, UOM, tanggal masuk, expired, qty, status QC, dan referensi PO |
| `list_packaging_stock_conditions` | `wh-bk.stock.view` | `q`, `item_id`, `condition`, `threshold`, `page`, `per_page`, `count_only` | Menampilkan agregat stok per tipe kemasan: total available, total reserved, jumlah batch, dan badge kondisi (Habis/Ada Booking/Ready) |
| `list_packaging_purchases` | `wh-bk.purchase.view` | `id`, `name`, `q`, `procurement_order_id`, `po_number`, `po_status`, `supplier_id`, `item_name`, `receive_status`, `date_from`, `date_to`, `page`, `per_page` | Menampilkan item PO bahan pengemas: nomor/tanggal/status PO, supplier, qty dipesan/diterima/sisa, UOM, dan status penerimaan |
| `list_packaging_issues` | `wh-bk.stock.release` | `id`, `name`, `q`, `stock_id`, `supplier_id`, `creator_id`, `item_name`, `product_id`, `date_from`, `date_to`, `page`, `per_page` | Menampilkan pengeluaran bahan pengemas: batch, nama kemasan, supplier, qty keluar, UOM, referensi, tanggal, operator, dan catatan |

### Tool PPIC

| Tool | Permission | Parameter | Fungsi |
|---|---|---|---|
| `list_ppic_material_checks` | `ppic.material-check.view` | `id`, `po_id`, `po_item_id`, `formula_id`, `uom_id`, `page`, `per_page` | Menampilkan daftar pengecekan kebutuhan bahan baku (PPIC): PO, item PO, formula, jumlah produksi, status booking, dan jumlah detail/cadangan/produksi |
| `get_ppic_material_check` | `ppic.material-check.view` | `ppic_material_check_id` | Menampilkan detail satu pengecekan bahan baku: PO, formula, detail bahan, cadangan stok, produksi, dan revisi formula |
| `get_ppic_material_check_chain` | `ppic.material-check.view` | `ppic_material_check_id` | Menampilkan **rantai lengkap end-to-end**: check → PO → customer → supplier → product → brand → formula → bahan baku (dengan ketersediaan stok, kekurangan, status booking, cadangan, dan gerakan stok) → produksi (nomor batch, qty, status produksi) |
| `list_ppic_material_check_details` | `ppic.material-check.view` | `id`, `check_id`, `ingredient_master_id`, `supplier_id`, `status_ketersediaan`, `rnd_approval_status`, `page`, `per_page` | Menampilkan detail bahan per pengecekan: bahan, persentase, qty kebutuhan, status ketersediaan, selisih kekurangan, cadangan stok, dan persetujuan R&D |
| `list_ppic_packaging_checks` | `ppic.packaging-check.view` | `id`, `po_id`, `po_item_id`, `formula_id`, `uom_id`, `page`, `per_page` | Menampilkan daftar pengecekan kebutuhan kemasan (PPIC): PO, item PO, customer, product, brand, formula, jumlah produksi, dan status booking |
| `get_ppic_packaging_check` | `ppic.packaging-check.view` | `ppic_packaging_check_id` | Menampilkan detail satu pengecekan kemasan: PO, customer, product, brand, formula, detail tipe kemasan (stok, cadangan), dan status booking |
| `list_productions` | `produksi` | `id`, `check_id`, `po_id`, `product_id`, `formula_id`, `category`, `machine_id`, `warehouse_id`, `q`, `page`, `per_page` | Menampilkan daftar produksi: nomor produksi, produk, formula, kategori, mesin, gudang, dan jumlah item |
| `get_production` | `produksi` | `production_id` | Menampilkan detail satu produksi: PO, produk, formula, mesin, gudang, dan item produksi dengan nomor batch |
| `list_production_items` | `produksi` | `id`, `production_id`, `batch_no`, `uom_id`, `machine_id`, `status`, `q`, `page`, `per_page` | Menampilkan item produksi: nomor batch, qty, qty diproduksi, qty tolak, tanggal produksi, expired date, mesin, dan status |

Catatan PPIC:

- Tool PPIC memakai permission `ppic.material-check.view` (bahan baku) atau `ppic.packaging-check.view` (kemasan), serta `produksi` untuk modul produksi. Tool hanya didaftarkan jika user memiliki permission terkait.
- `get_ppic_material_check_chain` adalah tool utama untuk menjawab pertanyaan rantai lengkap: siapa customer, apa formula-nya, apa saja bahan bakunya, apakah stok cukup atau kurang, apakah sudah dibooking PPIC atau belum, apakah sudah diproduksi atau belum, dan nomor batch produksi berapa.
- `list_production_items` mendukung pencarian prefix `batch_no` dan filter status untuk mengetahui batch produksi tertentu sudah turun atau belum.

Catatan warehouse:

- Tool bahan baku memakai permission `wh-ing.*`; tool bahan pengemas memakai permission `wh-bk.*`. Tool hanya didaftarkan jika user memiliki permission terkait.
- Daftar stok menyembunyikan batch yang sudah habis secara default. Set `include_exhausted=true` untuk menampilkan semua batch, atau gunakan tool `*_stock_conditions` untuk melihat agregat per item.
- `stock_condition` menerima `habis`, `ready`, `reserved`, `menipis`, atau `expired`. `condition` pada tool stock condition menerima `habis`, `ready`, `reserved`, atau `menipis`.
- `receive_status` pada tool pembelian adalah status turunan per item: `Sent` (belum diterima), `Partial`, `Received` (diterima penuh), atau `Return` (PO retur).
- Tool stok dan pembelian mendukung `count_only`; tool stok dan pembelian juga mendukung `count_by` untuk agregasi SQL. Tool stock condition mendukung `count_only`.

### Catatan akses

- **Formula** tidak difilter berdasarkan company.
- Modul **sample request** dan **pending request** dibatasi berdasarkan kode company user (prefix 3 karakter pada `no_request`). RND scope juga dapat mencakup prefix `RND`.
- Mode sample request mengikuti permission tertinggi: `monitoring` > `rnd` > `marketing`.
- Pada mode `rnd`, request berstatus `new` hanya terlihat jika dibuat oleh divisi RND/R&D.
- Mode tracking `sample_requests` (`tracking: true` atau `include` non-kosong) membutuhkan permission `view sample request tracking`. Section `formula` butuh formula access (`view formulas`/`monitoring formulas`); `delivery` butuh `view delivery notes` atau `view delivery monitoring`; `feedback` butuh `view sample feedback`; `approval` butuh `view product approvals`; `bpom` butuh `view bpom`.
- User tanpa `view formula specifications` tidak dapat memanggil tool spesifikasi, meskipun memiliki akses formula.
- `formulas` dengan `formula_id` tetap dapat dipakai tanpa `view procedures`, tetapi `procedures` bernilai `null` dan `procedures_restricted` bernilai `true`.
- `get_stability_header` menyatukan relasi stability: `formula`, `request`, `details` (titik observasi), `files` (lampiran/foto), `weeks` (ringkasan per minggu berisi `detail_ids`/`file_ids`), `share_links`, dan `signoffs`.
- `list_stability_files` dipakai untuk menelusuri lampiran lintas stability test atau memfilter foto berdasarkan minggu, tipe file, dan status print.
- Token share publik **tidak pernah** dikembalikan oleh MCP; response hanya menunjukkan `has_share_link`/`share_links` tanpa token atau URL upload.
- Tool master data (company, divisi, karyawan, user, supplier, ingredient, product, kategori produk, customer, customer contact, brand) hanya **read-only** dan mengikuti permission portal masing-masing.
- Data **product, kategori produk, dan monitoring product** tidak difilter per company; akses mengikuti permission `view products` / `view product categories`.
- Data **customer, customer contact, dan brand** dibatasi berdasarkan company user melalui sales PIC → employee → company. Role `Super Admin` dan `IT Raycorp` tidak dibatasi.
- `get_product_monitoring` memakai `section` untuk mengambil satu bagian saja. Tanpa `section`, semua bagian dikembalikan dengan batas: 100 baris detail, 25 baris history legal (`history_limit`, maksimal 25), 25 PO, dan 10 invoice per PO.
- Harga PO hanya dikembalikan jika user punya `view purchase order prices`; harga invoice hanya jika punya `view purchase order price invoice`. Jika tidak, nilainya `null` dan flag `prices_visible`/`invoice_prices_visible` bernilai `false`.
- Data sensitif tidak dikembalikan: KTP, NPWP, BPJS, rekening bank, password/token, dan path file. Untuk file hanya tersedia flag `has_*` atau nama lampiran.
- Semua tool `list_*` menerima `count_only` untuk pertanyaan jumlah. Tool master data (companies s.d. brands) juga menerima `count_by` dan `count_limit`. `count_by` hanya menerima kolom yang sudah di-whitelist per tool; tidak ada nama kolom dari input yang langsung masuk ke SQL.

### Menghitung jumlah tanpa scan

Untuk pertanyaan seperti "berapa banyak formula Salwa sebagai formulator tahun ini", jangan membuka `formulas` halaman demi halaman. Gunakan agregasi database:

| Kebutuhan | Cara |
|---|---|
| Jumlah total dengan filter | `formulas` dengan `group_by=total` |
| Jumlah per formulator/operator/creator | `formulas` dengan `group_by=formulator`/`operator`/`creator` |
| Sekaligus formulator + operator + creator untuk satu nama | `formulas` dengan `group_by=role` dan `person` |
| Jumlah per status/tahun/bulan/customer/brand/product | `formulas` dengan `group_by` terkait |
| Jumlah baris formula detail per phase/supplier/formula | `formulas` dengan `section=detail` dan `count_by=<kolom>` |
| Jumlah data dengan filter | `count_only=true` pada tool `formulas` dan semua tool `list_*` |
| Jumlah master data per kolom | `count_by=<kolom>` pada tool master data `list_*` |

Contoh:

```text
Berapa banyak formula Salwa sebagai formulator pada 2026?
→ formulas(year=2026, person="salwa", person_field="formulator", group_by="total")

Salwa jadi formulator, operator, dan creator masing-masing berapa?
→ formulas(year=2026, person="salwa", group_by="role")

Jumlah formula Salwa per bulan tahun ini?
→ formulas(year=2026, person="salwa", person_field="formulator", group_by="month")

Jumlah baris komposisi per phase?
→ formulas(section="detail", count_by="phase")

Ada berapa product aktif per brand?
→ list_products(count_by="brand", state="active")
```

Catatan:

- `person` memakai prefix nama yang ramah index (`salwa%`), bukan `%salwa%`.
- `formulator_id` dan `operator_id` memakai ID karyawan (`m_employee.id`), sedangkan `creator_id` memakai ID user (`users.id`).
- `year` diterjemahkan menjadi rentang `created_at` agar tetap ramah index.
- `group_by=role` mengembalikan tiga baris yang boleh tumpang tindih; `meta.total` adalah jumlah formula unik tempat nama tersebut muncul di peran mana pun.
- Semua hasil COUNT memakai SQL, bukan mengambil seluruh baris ke aplikasi. Batas `count_limit` adalah 50 grup.

### Pola pencarian master data

Semua tool master data memakai pola lookup yang ramah index, bukan `%LIKE%`:

| Parameter | Perilaku | Index |
|---|---|---|
| `id` | Exact primary key | Primary key |
| `name` | Exact match pada kolom nama | Index kolom nama |
| `q` | Prefix `value%` pada nama/kode, bukan `%value%` | Index kolom nama/kode |

- Kode unik (`code`, `supplier_code`, `employee_id`, `ingredient_code`, `cas_number`, `function_code`, `code_cat`, `code_cust`) juga dicocokkan saat memakai `q`.
- Kode non-unik (`sku_code` product dan `brand_code`) punya index biasa untuk cabang `q`.
- Jika nama lengkap sudah diketahui, pakai `name` (exact) agar query langsung satu baris.
- Index kolom nama ditambahkan oleh migration `2026_10_30_000000_add_master_data_lookup_indexes`, `2026_10_30_000001_add_portal_lookup_indexes`, dan `2026_10_30_000002_add_portal_lookup_code_indexes`; jalankan `php artisan migrate` sekali.
- Pagination tetap memakai batas global: `per_page` maksimal `25` dan maksimal `250` baris per kombinasi filter.

### Parameter `formulas`

Tool ini menggantikan `list_formulas`, `count_formulas`, `get_formula`, `list_formula_details`, dan `get_formula_detail`.

| Parameter | Tipe | Default | Keterangan |
|---|---|---|---|
| `section` | enum | `formula` | `formula` untuk daftar/detail/agregat formula; `detail` untuk baris komposisi. Jika diisi `formula_detail_id`, `ingredient_master_id`, `supplier_id`, `function_id`, `phase`, `count_by`, `id`, `name`, atau `q`, section `detail` dipilih otomatis |
| `formula_id` | integer | - | Di section `formula`: mengembalikan satu formula beserta komposisi. Di `section=detail`: memfilter baris komposisi |
| `formula_detail_id` | integer | - | Mengembalikan satu baris komposisi berdasarkan ID |
| `search` | string | - | Mencari `formula_no`, `product_name`, dan nama customer. Kata `inovasi`/`innovation` juga mencocokkan formula inovasi |
| `product_name` | string | - | Filter nama produk saja (`t_formula.product_name`), tersedia di list dan count |
| `brand_name` | string | - | Filter nama brand dari sample request, tersedia di list dan count |
| `customer_name` | string | - | Filter nama customer saja (`m_customer.nama_customer`), tersedia di list dan count |
| `sales_name` | string | - | Filter nama Sales/PIC (Marketing) saja (`m_company.nama` dari `sales_id`), tersedia di list dan count |
| `sales_code` | string | - | Filter kode Sales/PIC (Marketing) saja (`m_company.code` dari `sales_id`), tersedia di list dan count |
| `formulator_name` | string | - | Filter nama formulator saja (`m_employee.name`), tersedia di list dan count |
| `operator_name` | string | - | Filter nama operator saja (`m_employee.name`), tersedia di list dan count |
| `creator_name` | string | - | Filter nama user pembuat saja (`users.name`), tersedia di list dan count |
| `updater_name` | string | - | Filter nama user terakhir yang mengubah saja (`users.name`), tersedia di list dan count |
| `name_match` | enum | `prefix` | Cara cocokkan `product_name`/`brand_name`/`customer_name`/`sales_name`/`sales_code`/`formulator_name`/`operator_name`/`creator_name`/`updater_name`: `exact`, `prefix`, `contains` |
| `status` | enum | `all` | `all`, `draft`, `checking`, `release`, `update` |
| `count_only` | boolean | `false` | Mengembalikan hanya COUNT SQL untuk filter aktif |
| `page` | integer | `1` | Halaman, mulai dari 1. Halaman yang melewati batas `max_rows` akan ditolak |
| `per_page` | integer | `10` | Jumlah baris per halaman, maksimal `25` |
| `formulator_id` | integer | - | ID karyawan formulator (`m_employee.id`) |
| `operator_id` | integer | - | ID karyawan operator (`m_employee.id`) |
| `creator_id` | integer | - | ID user pembuat (`users.id`) |
| `customer_id` | integer | - | ID customer |
| `brand_id` | integer | - | ID brand dari sample request terkait |
| `sample_request_id` | integer | - | ID sample request |
| `group_by` | enum | `total` | Agregat formula: `total`, `role`, `formulator`, `operator`, `creator`, `status`, `year`, `month`, `customer`, `brand`, `product` |
| `year` | integer | - | Filter tahun `created_at` |
| `date_from` / `date_to` | string | - | Rentang `created_at` (`Y-m-d`) |
| `person` | string | - | Prefix nama formulator/operator/creator; wajib untuk `group_by=role` |
| `person_field` | enum | `formulator` | `formulator`, `operator`, `creator`, `any` |
| `count_limit` | integer | `25` | Maksimal baris grup agregat (maksimal `50`) |
| `ingredient_master_id` | integer | - | Section `detail`: filter bahan baku |
| `supplier_id` | integer | - | Section `detail`: filter supplier |
| `function_id` | integer | - | Section `detail`: filter fungsi bahan |
| `phase` | string | - | Section `detail`: filter phase persis |
| `count_by` | enum | - | Section `detail`: `formula`, `phase`, `supplier` |
| `id` / `name` / `q` | integer/string | - | Lookup baris komposisi: ID persis, nama kolom ID persis, prefix ID |

Pagination dibatasi agar AI tidak melakukan bulk scan: maksimal `250` baris per kombinasi filter, dan maksimal `25` baris per halaman. Jika data yang dicari lebih banyak, persempit filter; jangan menaikkan `per_page` atau melanjutkan nomor halaman di luar batas.

Contoh:

```text
Daftar formula release 10 terbaru
→ formulas(status="release", per_page=10)

Detail formula + komposisi
→ formulas(formula_id=123)

Jumlah formula per formulator
→ formulas(group_by="formulator")

Baris komposisi formula 123
→ formulas(section="detail", formula_id=123)

Satu baris komposisi
→ formulas(formula_detail_id=456)

Cari formula by produk
→ formulas(product_name="Vitamin C", name_match="prefix")

Cari formula by brand
→ formulas(brand_name="Wardah", name_match="exact")

Cari formula by customer
→ formulas(customer_name="Salwa", name_match="contains")

Cari formula by Sales/Marketing (company)
→ formulas(sales_name="MYKLON", name_match="exact")

Cari formula by kode Sales/Marketing
→ formulas(sales_code="MYK", name_match="prefix")

Cari formula by Tim Formulasi
→ formulas(formulator_name="apt. IVANA AZIZATUN NADHIROH S.Farm", operator_name="NOVI AMELIA", name_match="exact")

Cari formula by created/updated by
→ formulas(creator_name="SALWA NURFITRIA, S.Si", updater_name="apt. IVANA AZIZATUN NADHIROH S.Farm", name_match="contains")

Hitung formula by brand
→ formulas(brand_name="Wardah", name_match="exact", group_by="total")

Hitung formula by Sales/Marketing
→ formulas(sales_name="MYKLON", name_match="exact", group_by="total")
```

### Parameter `sample_deliveries`

Tool ini menggantikan `list_sample_deliveries` dan `list_sample_delivery_items`. Untuk Surat Jalan PO berbasis PO, gunakan `delivery_notes` (`section=header`), bukan tool ini.

| Parameter | Tipe | Default | Keterangan |
|---|---|---|---|
| `section` | enum | `header` | `header` untuk SJ Sampel, `item` untuk baris pengiriman. Filter khusus item (`formula_id`, `unit_id`, `status_item`, `is_approved`, `sample_delivery_item_id`) otomatis memilih `item` |
| `sample_delivery_id` | integer | - | Di `header`: detail satu SJ beserta item. Di `item`: filter item berdasarkan SJ |
| `sample_delivery_item_id` | integer | - | Detail satu baris pengiriman |
| `sj_no` | string | - | Nomor SJ persis, tersedia di kedua section |
| `q` | string | - | Prefix `sj_no`, tersedia di kedua section |
| `search` | string | - | Header: `sj_no`, penerima, customer, sender. Item: remark, no/produk formula, `sj_no` |
| `customer_id` / `sender_id` | integer | - | Filter header berdasarkan customer / pengirim |
| `status_delivery` | string | - | Filter header: `draft`, `sent`, `received`, `revision`, `cancelled` |
| `delivery_date_from` / `delivery_date_to` | string | - | Rentang tanggal SJ (`Y-m-d`) |
| `formula_id` / `unit_id` | integer | - | Filter item berdasarkan formula / UOM |
| `status_item` | string | - | Filter item: `pending`, `received`, `revision`, `cancelled` |
| `is_approved` | boolean | - | Filter item yang sudah/belum di-approve |
| `date_from` / `date_to` | string | - | Rentang tanggal item (`Y-m-d`) |
| `group_by` | enum | `total` | Header: `status`, `customer`, `sender`. Item: `status`, `approved`, `formula`, `delivery` |
| `count_only` | boolean | `false` | Mengembalikan COUNT SQL untuk filter aktif |
| `count_limit` | integer | `25` | Maksimal baris agregat (maksimal `50`) |
| `page` / `per_page` | integer | `1` / `10` | Pagination dengan batas global `25` per halaman dan `250` baris |

Contoh:

```text
Daftar Surat Jalan Sampel
→ sample_deliveries(per_page=10)

Detail SJ + seluruh item
→ sample_deliveries(sample_delivery_id=123)

Item dari SJ 123
→ sample_deliveries(section="item", sample_delivery_id=123)

Detail satu item
→ sample_deliveries(section="item", sample_delivery_item_id=456)

Cari SJ by nomor
→ sample_deliveries(q="001/SJ")

Cari item by formula
→ sample_deliveries(formula_id=789)

Hitung SJ per status
→ sample_deliveries(group_by="status")

Hitung item revision
→ sample_deliveries(section="item", status_item="revision", group_by="total")
```

### Parameter `delivery_notes`

Empat tool lama (`list_delivery_notes`, `get_delivery_note`, `list_delivery_note_items`, `list_delivery_note_signoffs`) sudah tidak terdaftar. Semua section memakai `view delivery notes`. Tool ini berbeda dengan `sample_deliveries` yang khusus Surat Jalan Sampel.

| Section | Sumber | Detail ID | Filter utama | `group_by` |
|---|---|---|---|---|
| `header` (default) | `t_delivery_note` | `delivery_note_id` | `sj_no`, `order_number`, `company_id`, `customer_id`, `po_id`, `status`, `category_code`, `delivery_date_from`/`delivery_date_to` | `total`, `status`, `category_code`, `company`, `customer`, `po` |
| `item` | `t_delivery_note_item` | `delivery_note_item_id` | `delivery_note_id`, `item_type`, `product_id`, `batch_no` | `total`, `item_type`, `delivery_note`, `product` |
| `signoff` | `t_delivery_note_signoffs` | `delivery_note_signoff_id` | `delivery_note_id`, `role`, `sign_status`, `sign_method`, `signed_by`, `has_photo` | `total`, `role`, `sign_status`, `sign_method`, `delivery_note` |
| `tracking` | `t_delivery_note` ⋈ `t_purchase_orders` ⋈ `t_invoices` | `po_id` | `payment_status`, `has_invoice`, `po_number`, `po_date_from`/`po_date_to`, `sj_no`, `delivery_date_from`/`delivery_date_to`, `customer_id`, `supplier_id`, `department_id`, `company_id` | `total`, `status`, `customer`, `supplier`, `company`, `department` |

Catatan:

- `id` masih diterima sebagai alias detail ID sesuai section, dan `name` sebagai alias `q`. `count_by` masih diterima sebagai alias `group_by`.
- Detail `header` otomatis menyertakan `items` (dengan produk/UOM) dan `signoffs` (dengan user penandatangan).
- Status dihitung dari histori tanda tangan: `draft` → `warehouse` → `qc` → `driver` → `received`, plus `pending`/`cancelled` yang diatur manual.
- `foto` tanda tangan tidak dikirim mentah; hanya `has_photo`.

**Section `tracking`** — satu baris per PO `type=in` yang punya minimal satu surat jalan. Tiap baris membawa daftar `delivery_notes`, data `po`, daftar `invoices`, serta ringkasan `invoice_amount` / `paid_amount` / `outstanding_amount`. Proforma yang sudah dikonversi (`closed_at IS NOT NULL`) tidak dihitung.

| `payment_status` | Arti | Label |
|---|---|---|
| `belum_lunas` | Ada invoice billable dengan `unpaid_balance > 0` (gabungan unpaid + partial) | - |
| `unpaid` | Invoice billable belum dibayar sama sekali | `BELUM BAYAR` |
| `partial` | Invoice billable sudah dibayar sebagian | `SEBAGIAN` |
| `paid` | Semua invoice billable lunas (`unpaid_balance <= 0`) | `LUNAS` |
| `no_invoice` | PO sudah dikirim tapi belum punya invoice billable | `BELUM DITAGIH` |

Alias Bahasa Indonesia diterima: `belum lunas`, `belum_bayar`, `sebagian`, `lunas`, `belum ditagih`. Filter `has_invoice=true/false` menyaring ada/tidaknya invoice billable. `department_id` adalah alias `po_source`; `company_id` berasal dari SJ (`t_delivery_note.company_id`).

Contoh:

```text
Daftar Surat Jalan PO
→ delivery_notes(per_page=10)

Detail SJ + item + tanda tangan
→ delivery_notes(delivery_note_id=123)

Item dari SJ 123
→ delivery_notes(section="item", delivery_note_id=123)

Cari item by produk
→ delivery_notes(section="item", q="Paracetamol")

Tanda tangan yang belum disetujui
→ delivery_notes(section="signoff", sign_status="pending")

Hitung SJ per status
→ delivery_notes(group_by="status")

PO sudah di surat jalan tapi belum lunas
→ delivery_notes(section="tracking", payment_status="belum_lunas")

PO belum ditagih (sudah dikirim, belum ada invoice)
→ delivery_notes(section="tracking", payment_status="no_invoice")

Tracking PO tertentu beserta SJ dan invoice-nya
→ delivery_notes(section="tracking", po_id=123)

Rekap PO belum lunas per customer
→ delivery_notes(section="tracking", payment_status="belum_lunas", group_by="customer")
```

### Parameter `management_prices`

Tool ini menggantikan `list_prices` dan `get_price`. Empat section memakai permission berbeda dan bisa dipilih otomatis lewat ID/filter unik.

| Section | Sumber | Permission | Detail ID | Filter utama | `group_by` |
|---|---|---|---|---|---|
| `price` (default) | `m_prices` + context | `view raw prices` | `price_id` | `context` (`product_variant`/`produk_jadi`, `packaging_type`/`bahan_pengemas`, `ingredients_technical`/`bahan_baku`), `context_id`, `status`, `currency_code`, `parent_id`, `name`/`product_name`/`brand_name`/`supplier_name`/`name_match` | `total`, `context_type`, `status`, `currency`, `parent` |
| `hpp` | `t_hpp_calculations` | `view hpp calculations` atau `create hpp calculations` | `hpp_calculation_id` | `hpp_no`, `formula_number`, `formula_id`, `customer_id`, `status`, `is_locked`, `creator_id`, `date_from`/`date_to` | `total`, `status`, `locked`, `customer`, `formula`, `creator` |
| `quotation` | `t_quotations` | `view/create/edit/approve quotations` | `quotation_id` | `quotation_no`, `customer_id`, `company_id`, `status`, `creator_id`, `approver_id`, `date_from`/`date_to` | `total`, `status`, `customer`, `company`, `creator` |
| `parameter` | `t_costing_parameters` | `manage costing parameters` | `parameter_id` | `code`, `name`, `parameter_type`, `application_stage`, `is_active`, `effective_from`/`effective_to` | `total`, `type`, `stage`, `active` |

Contoh:

```text
Harga produk jadi (semua MOQ)
→ management_prices(context="product_variant", per_page=10)

Detail satu harga
→ management_prices(price_id=123)

Cari harga by produk/brand
→ management_prices(product_name="Wardah", brand_name="Wardah", name_match="contains")

Daftar HPP + rincian
→ management_prices(section="hpp", per_page=5)
→ management_prices(hpp_calculation_id=12)

Hitung quotation per customer
→ management_prices(section="quotation", group_by="customer")

Parameter biaya aktif
→ management_prices(section="parameter", is_active=true)
```

### Parameter `purchase_orders`

Tool ini hanya membaca PO dengan `type=in` karena fitur PO Out sudah dihapus. Empat tool lama (`list_purchase_orders`, `get_purchase_order`, `list_purchase_order_items`, `get_purchase_order_item`) sudah tidak terdaftar.

| Section | Sumber | Detail ID | Filter utama | `group_by` |
|---|---|---|---|---|
| `header` (default) | `t_purchase_orders` | `purchase_order_id` | `po_number`, `order_number`, `customer_id`, `supplier_id`, `brand_id`, `po_source`, `po_category`, `status_order_id`, `is_locked`, `is_import`, `po_date_from`/`po_date_to` | `total`, `customer`, `supplier`, `brand`, `status`, `category`, `source`, `locked`, `import` |
| `item` | `t_purchase_orders_items` | `purchase_order_item_id` | `purchase_orders_id`, `product_id`, `item_type`, `formula_id`, `status_notif`, `status_verif`, `status_harga`, `status_pembayaran`, `status_po_ingredient`, `status_po_packaging`, `is_scaleup` | `total`, `purchase_order`, `product`, `brand`, `formula`, `item_type`, `notification`, `verification`, `price_status` |

Contoh:

```text
Daftar PO In
→ purchase_orders(per_page=10)

Detail satu PO + item/invoice/signoff
→ purchase_orders(purchase_order_id=123)

Item PO tertentu
→ purchase_orders(section="item", purchase_orders_id=123)

Hitung PO per customer
→ purchase_orders(group_by="customer")

Hitung item per status harga
→ purchase_orders(section="item", group_by="price_status")
```

### Parameter `purchase_orders` — `section=finance`

`section=finance` membutuhkan `view purchase order prices` selain `view purchase orders in`.

Definisi penting:

- **Billable invoice** = `FINAL` atau `PROFORMA` yang belum dikonversi (`closed_at IS NULL`). Proforma yang sudah `closed_at`/punya `final_invoice_id` tidak dihitung lagi karena DP-nya sudah dialokasikan ke invoice final oleh `InvoiceService`.
- **Outstanding** = `SUM(unpaid_balance)` invoice billable per PO.
- **Unbilled** = `PO.grand_total - SUM(billable invoice grand_total)`.
- **Partial invoice** = sudah punya invoice billable, tetapi total invoice billable masih di bawah `PO.grand_total`.
- **Aging** = PO tanpa invoice dihitung dari `po_date`; PO dengan invoice belum lunas dihitung dari `invoice.due_date` terawal yang masih unpaid. Bucket: `0-7`, `8-30`, `31-60`, `61-90`, `90+`.
- **Overdue** = `age_days >= overdue_days` (default 30).
- **Department** = `po_source` / `m_company` (bukan divisi karyawan).

| `report` | Fungsi |
|---|---|
| `summary` | Total PO, total nilai PO, invoice, paid, outstanding, unbilled. Bisa `group_by=supplier|department|customer|status` |
| `without_invoice` | PO In yang belum punya invoice billable |
| `without_proforma` | PO yang belum punya invoice `PROFORMA` sama sekali |
| `proforma_without_invoice` | Proforma masih open, belum dikonversi ke final |
| `outstanding_billing` | PO dengan `unpaid_balance > 0` |
| `partial_invoice` | PO yang baru ditagih sebagian |
| `invoice_tracking` | Status penagihan tiap PO + invoice terakhir |
| `invoice_history` | Seluruh invoice (termasuk proforma closed) per PO |
| `po_aging` | Agregat umur per bucket `0-7`, `8-30`, `31-60`, `61-90`, `90+` |
| `overdue_po` | PO/invoice yang lewat batas `overdue_days` |
| `outstanding_per_supplier` | Outstanding dikelompokkan per supplier |
| `outstanding_per_department` | Outstanding dikelompokkan per `po_source` / company |
| `supplier_transaction_summary` | Jumlah & nilai PO/invoice/outstanding per supplier |
| `department_transaction_summary` | Jumlah & nilai PO/invoice/outstanding per company |
| `financial_report` | Ringkasan per `period=day|week|month|year` dari `po_date` |
| `monthly_comparison` | Perbandingan PO vs invoice per bulan |
| `invoice_over_po` | PO dengan total invoice billable melebihi nilai PO |
| `duplicate_invoice` | `invoice_no` yang muncul lebih dari sekali |
| `invoice_without_po_reference` | Invoice dengan `po_id = NULL` |
| `proforma_vs_invoice` | Proforma yang sudah punya final invoice + selisih nominal |
| `cancelled_po` | PO status `CANCELED_PO` yang masih punya invoice |
| `completed_without_invoice` | PO status `DONE_PO` tanpa invoice billable |
| `outstanding_priority` | Outstanding terbesar dengan umur terlama |

Alias yang diterima antara lain `po_summary`, `po_belum_invoice`, `po_tanpa_proforma`, `duplicate_invoice_detection`, dan `outstanding_priority_report`.

Contoh:

```text
Ringkasan seluruh PO
→ purchase_orders(section="finance", report="summary")

Ringkasan per company
→ purchase_orders(section="finance", report="summary", group_by="department")

PO belum invoice
→ purchase_orders(section="finance", report="without_invoice", per_page=25)

Outstanding per supplier
→ purchase_orders(section="finance", report="outstanding_per_supplier")

Aging per 30 September 2026
→ purchase_orders(section="finance", report="po_aging", as_of_date="2026-09-30")

Overdue lebih dari 60 hari
→ purchase_orders(section="finance", report="overdue_po", overdue_days=60)

Laporan bulanan
→ purchase_orders(section="finance", report="financial_report", period="month")

Invoice dobel
→ purchase_orders(section="finance", report="duplicate_invoice")
```

### Parameter `invoices`

Empat tool invoice lama (`list_invoices`, `get_invoice`, `list_invoice_items`, `get_invoice_item`) sudah tidak terdaftar. Semua akses invoice memakai `view purchase order price invoice`.

| Section | Sumber | Detail ID | Filter utama | `group_by` |
|---|---|---|---|---|
| `header` (default) | `t_invoices` | `invoice_id` | `invoice_no`, `po_id`, `po_number`, `customer_id`, `supplier_id`, `department_id`, `company_id`, `bank_account_id`, `type`, `is_ppn`, `is_pph23`, `status`, `date_from`/`date_to`, `due_date_from`/`due_date_to` | `total`, `type`, `is_ppn`, `is_pph23`, `company`, `bank`, `po` |
| `item` | `t_invoice_items` | `invoice_item_id` | `invoice_id`, `description` | `total`, `invoice`, `description` |
| `finance` | `t_invoices` + PO/pembayaran | lewat `invoice_id` | `report`, `as_of_date`, `date_from`, `date_to`, `period`, `overdue_days`, `check`, `status`, `customer_id`, `supplier_id`, `company_id`, `bank_account_id` | lihat tabel laporan di bawah |

Definisi penting:

- Tidak ada kolom `status`, `invoice_date`, `customer_id`, `supplier_id`, `ppn_amount` di `t_invoices`. Status = `LUNAS` (`unpaid_balance <= 0`), `SEBAGIAN` (`total_paid > 0`), `BELUM BAYAR`, atau `converted` untuk proforma yang sudah `closed_at`. Customer/supplier diambil lewat `po_id`. Tanggal invoice = `created_at`.
- **Billable invoice** = `FINAL` atau `PROFORMA` yang belum dikonversi (`closed_at IS NULL`). Proforma yang sudah dikonversi tidak dihitung ulang karena DP-nya sudah masuk ke invoice final.
- **PPN** dihitung `((grand_total + pph23_amount) * tax_rate_value / (100 + tax_rate_value))`, mengikuti rumus `InvoiceService` (`grand_total = base + PPN - PPh23`).
- **Aging/overdue** dihitung dari `due_date` terhadap `as_of_date` (default hari ini). Bucket: `0-7`, `8-30`, `31-60`, `61-90`, `90+`.
- **Department** = `po_source` / `m_company` (bukan divisi karyawan).

| `report` | Fungsi |
|---|---|
| `summary` | Jumlah invoice, total nominal, paid, outstanding, PPN, PPh23, diskon, dan DP. Bisa `group_by=type|status|customer|supplier|company|bank|day|week|month|year` |
| `list_detail` | Daftar/detail invoice lengkap + item per invoice |
| `status_monitoring` | Rekap `PROFORMA`/`FINAL` × `LUNAS`/`SEBAGIAN`/`BELUM BAYAR`/`converted` |
| `outstanding` | Invoice dengan sisa tagihan (`unpaid_balance > 0`) |
| `unpaid` | Invoice belum dibayar sama sekali (`total_paid <= 0`) |
| `partial_payment` | Invoice baru dibayar sebagian (`total_paid > 0` dan masih ada outstanding) |
| `overdue` | Invoice lewat `due_date`; `overdue_days` jadi batas minimum bila diisi |
| `aging` | Agregat sisa tagihan per bucket umur keterlambatan |
| `payment_history` | Riwayat `t_payment_logs` per invoice, termasuk status verifikasi |
| `ppn_analysis` | Total invoice PPN vs non-PPN + nominal PPN dan rincian per tarif |
| `pph23_analysis` | Invoice ber-PPh23 + nominal, tarif, dan rincian per tarif |
| `discount_analysis` | Diskon nominal, persentase, dan tanpa diskon |
| `dp_analysis` | Invoice dengan DP/tanpa DP + nominal dan persentase rata-rata |
| `item_analysis` | Barang invoice: qty, harga rata-rata, dan subtotal per deskripsi |
| `proforma_final_tracking` | Hubungan proforma → invoice final + selisih nominal |
| `vs_po_comparison` | Perbandingan total invoice billable vs `PO.grand_total` |
| `by_customer_supplier` | Rekap per customer/supplier (`group_by=both|customer|supplier`) |
| `by_company_bank` | Rekap per company/rekening bank (`group_by=both|company|bank`) |
| `validation` | Deteksi duplikat `invoice_no`, invoice melebihi PO, dan ketidaksesuaian pajak (`check=all|duplicate|over_invoice|tax_mismatch`) |
| `financial_report` | Laporan harian/mingguan/bulanan/tahunan (`period=day|week|month|year`) |

Alias yang diterima antara lain `invoice_summary`, `ringkasan_invoice`, `sisa_tagihan`, `belum_bayar`, `pembayaran_sebagian`, `jatuh_tempo`, `riwayat_pembayaran`, `analisis_ppn`, `analisis_pph23`, `proforma_vs_invoice`, `invoice_vs_po`, `validasi_invoice`, dan `laporan_keuangan_invoice`.

Contoh:

```text
Ringkasan invoice
→ invoices(section="finance", report="summary")

Invoice belum bayar
→ invoices(section="finance", report="unpaid", per_page=25)

Aging tagihan per 30 September 2026
→ invoices(section="finance", report="aging", as_of_date="2026-09-30")

Riwayat pembayaran satu invoice
→ invoices(section="finance", report="payment_history", invoice_id=123)

Cek duplikat dan pajak
→ invoices(section="finance", report="validation", check="all")

Laporan bulanan invoice
→ invoices(section="finance", report="financial_report", period="month")

Invoice per customer
→ invoices(section="finance", report="by_customer_supplier", group_by="customer")
```

### Parameter `get_product_monitoring`

| Parameter | Tipe | Default | Keterangan |
|---|---|---|---|
| `product_id` | integer | - | ID product dari `list_products` |
| `section` | enum | `all` | `all`, `overview`, `sample-request`, `formulation`, `specification`, `procedures`, `product-approval`, `bpom`, `halal`, `kemenkes`, `delivery`, `purchase-orders` |
| `history_limit` | integer | `10` | Jumlah baris riwayat legal BPOM/halal/kemenkes (maksimal 25) |

Gunakan `section` saat hanya butuh satu bagian agar response tetap ringan. Contoh: `section=formulation` hanya mengembalikan komposisi formula, bukan seluruh halaman monitoring.

### Parameter `list_products`

| Parameter | Tipe | Default | Keterangan |
|---|---|---|---|
| `id` / `name` / `q` | integer/string | - | Lookup exact ID, exact name, atau prefix nama/SKU |
| `brand_id` / `category_id` / `formulation_id` | integer | - | Filter relasi |
| `status` | string | - | Status product, misalnya `active` atau `Draft` |
| `state` | enum | `active` | `active`, `trashed`, atau `all` |

### Nilai filter modul RND

| Tool | Parameter | Nilai |
|---|---|---|
| `list_formula_specifications` | `specification_status` | `all`, `no_specification`, atau status seperti `PENDING`, `PROCESS`, `FINISH`, `CANCEL`, `CANCELED` |
| `list_formulation_verifications` | `status` | `all`, `pending`, `VERIFIED_FORM`, `PENDING_FORM`, `CANCELED_FORM` |
| `list_expired_products` | `filter` | `all`, `belum` (belum ada expired date), `sudah` (sudah ada expired date) |
| `list_stability_headers` | `is_import` | `1` atau `0`; kosongkan untuk semua |
| `list_stability_headers` | `overall_status` | `Stabil`, `Stabil dg Catatan`, `Tidak Stabil`, `Proses`, `Masih Doc Aja`, `Tidak Lanjut` |
| `list_stability_headers` | `formula_id` / `request_id` | ID formula / sample request untuk menelusuri relasi |
| `list_stability_files` | `stability_id` / `point_type_weeks` | Filter header stability dan minggu observasi |
| `list_stability_files` | `is_image` / `print_visible` / `has_share_link` | `true`/`false` untuk foto, tampil di print, dan status share link |
| `sample_requests` | `status_filter` | `all`, `new`, `pending`, `release`, `reject`, `cancel`, `hold` (`pending` = Menunggu Review / Sedang Ditinjau) |
| `sample_requests` | `request_type` | `all`, `rnd`, `non_rnd`, `innovation` | Filter menurut tip request: prefix `RND`, bukan prefix RND, atau inovasi |
| `sample_requests` | `sales_pic` / `sales_pic_filter` | Nama prefix PIC atau User ID PIC (`Customer.sales_pic_id`) | Filter sample request berdasarkan sales PIC customer |
| `sample_requests` | `has_formula` | `true` / `false` | Filter sample request yang sudah/belum punya formula |
| `sample_requests` | `delivery_status` | `all`, `none`, `draft`, `sent`, `received`, `revision`, `cancelled` | Filter berdasarkan status pengiriman formula (`none` = belum ada pengiriman) |
| `sample_requests` | `feedback_status` | `all`, `none`, `has_feedback`, `pending`, `received`, `revision`, `cancelled` | Filter berdasarkan status feedback item pengiriman (`none` = belum ada feedback) |
| `sample_requests` | `group_by` | `total`, `status`, `month`, `year`, `customer`, `brand`, `category`, `creator`, `product`, `type_request`, `request_source` | Agregasi dengan perhitungan SQL |
| `sample_requests` | `tracking` | `true` / `false` (default `false`) | Mode detail lengkap: `progress` (jumlah formula, pengiriman, feedback, approval, BPOM) + `sections`. Membutuhkan permission `view sample request tracking` |
| `sample_requests` | `include` | Subset `formula`, `delivery`, `feedback`, `approval`, `bpom` | Dalam tracking mode, batasi section yang dikembalikan; perlu permission `view sample request tracking` dan permission modul terkait per section |
| `sample_requests` | `field` | `no_request`, `product_name`, `type_request`, `product_purpose`, `benchmark`, `distribution_channel`, `skin_type`, `product_application`, `claim`, `how_to_use`, `color`, `fragrance`, `formulation`, `active_ingredients`, `note_marketing`, `note_rnd`, `request_source`, `status` | Whitelist filter satu field (combine dengan `value` / `field_match`) |
| `sample_requests` | `field_match` | `prefix`, `exact`, `contains` | Match mode untuk `field` / `value` |

Semua tool daftar memakai batas pagination yang sama: `per_page` maksimal `25`, maksimal `250` baris per kombinasi filter, dan halaman di luar jendela tersebut ditolak.

Contoh prompt setelah terhubung:

```text
Tampilkan 10 formula release terbaru.
Berapa banyak formula Salwa sebagai formulator pada tahun 2026?
Salwa jadi formulator, operator, dan creator masing-masing berapa?
Berapa jumlah formula per bulan tahun ini?
Ada berapa product per brand?
Cari formula yang mengandung kata "inovasi".
Tampilkan detail formula dengan ID 123.
Siapa saya, dan status formula apa yang boleh saya lihat?
Tampilkan formula release yang belum memiliki spesifikasi.
Tampilkan prosedur formula LCA/0001/001/010126.
Tampilkan item PO finished good yang belum diverifikasi.
Tampilkan batch produksi yang belum memiliki expired date.
Tampilkan stability test yang masih berstatus Proses.
Tampilkan lampiran dan foto stability test LCA26-0370 beserta minggunya.
Cari semua foto stability test untuk formula Hair Oil.
Tampilkan sample request release yang belum dibuatkan formula.
Tampilkan sample request marketing terbaru untuk company saya.
Tampilkan daftar company.
Cari karyawan dengan nama persis "ACHMAD FRIDAYU".
Siapa saja user aktif dengan role Registrasi?
Tampilkan supplier bertipe Bahan Baku yang statusnya Active.
Cari ingredient master dengan nama persis "GINSENG-P PDRN".
Tampilkan 10 INCI milik ingredient master ID 348.
Tampilkan product dengan nama persis "Serum Bright".
Tampilkan monitoring product ID 516 bagian formulasi saja.
Tampilkan product yang brand-nya GLOWSKIN.
Tampilkan daftar kategori produk beserta jumlah product.
Cari customer dengan nama persis "Ulfa".
Tampilkan customer PT Rayandra beserta alamat dan contact-nya.
Tampilkan brand yang dimiliki customer ID 1.
```

---

## 4. Cara tercepat: OpenCode

OpenCode mendukung remote MCP dan OAuth otomatis, termasuk Dynamic Client Registration.

### 4.1 Tambahkan server

```bash
opencode mcp add erp-global --url https://erp.example.com/mcp
```

Atau tambahkan manual ke file konfigurasi OpenCode (`opencode.json` / `opencode.jsonc`):

```json
{
  "$schema": "https://opencode.ai/config.json",
  "mcp": {
    "erp-global": {
      "type": "remote",
      "url": "https://erp.example.com/mcp",
      "enabled": true
    }
  }
}
```

Tidak perlu mengisi `clientId` atau `clientSecret`. OpenCode akan mendaftar sendiri melalui DCR saat menemukan respons `401`.

### 4.2 Login dan authorize

```bash
opencode mcp auth erp-global
```

Langkah yang terjadi:

1. OpenCode membuka browser.
2. Browser diarahkan ke halaman login ERP (jika belum login).
3. User login memakai akun ERP.
4. Muncul halaman consent OAuth. Periksa nama aplikasi, lalu setujui.
5. OpenCode menerima authorization code, menukarnya dengan token, dan menyimpan token.

Setelah berhasil, cek status:

```bash
opencode mcp list
```

Atau untuk melihat status autentikasi:

```bash
opencode mcp auth list
```

### 4.3 Gunakan tool

Setelah terhubung, tool dari server akan tersedia di OpenCode. Contoh prompt:

```text
Gunakan erp-global untuk menampilkan 10 formula release terbaru.
```

### 4.4 Logout

```bash
opencode mcp logout erp-global
```

Token akan dihapus dari penyimpanan kredensial OpenCode.

### 4.5 Debug

Jika koneksi gagal:

```bash
opencode mcp debug erp-global
```

Perintah ini menampilkan status autentikasi, tes konektivitas HTTP, dan alur discovery OAuth.

---

## 5. Alur OAuth untuk client lain

Client lain bisa terhubung jika mendukung:

- Remote MCP over HTTP
- OAuth 2.0 Authorization Code
- PKCE S256
- Dynamic Client Registration (disarankan), atau client yang didaftarkan manual oleh admin

Alur standar:

```text
1. GET  /.well-known/oauth-authorization-server
2. POST /oauth/register
3. Buka /oauth/authorize di browser (PKCE S256)
4. User login ERP + consent
5. Terima authorization code di redirect URI
6. POST /oauth/token (tukar code dengan token)
7. POST /mcp dengan header Authorization: Bearer <access_token>
```

### 5.1 Discovery

```http
GET https://erp.example.com/.well-known/oauth-authorization-server
```

Contoh respons:

```json
{
  "issuer": "https://erp.example.com",
  "authorization_endpoint": "https://erp.example.com/oauth/authorize",
  "token_endpoint": "https://erp.example.com/oauth/token",
  "registration_endpoint": "https://erp.example.com/oauth/register",
  "response_types_supported": ["code"],
  "code_challenge_methods_supported": ["S256"],
  "scopes_supported": ["mcp:use"],
  "grant_types_supported": ["authorization_code", "refresh_token"],
  "token_endpoint_auth_methods_supported": ["none", "client_secret_basic", "client_secret_post"]
}
```

Jika MCP endpoint dipanggil tanpa token, server mengembalikan `401` dengan header:

```http
WWW-Authenticate: Bearer realm="mcp", resource_metadata="https://erp.example.com/.well-known/oauth-protected-resource/mcp"
```

### 5.2 Registrasi client (DCR)

```http
POST https://erp.example.com/oauth/register
Content-Type: application/json
```

Contoh body:

```json
{
  "client_name": "Aplikasi Saya",
  "redirect_uris": [
    "http://localhost:3000/oauth/callback"
  ]
}
```

Contoh respons `201`:

```json
{
  "client_id": "01a16c37-38a1-7359-adad-95bde018c033",
  "grant_types": ["authorization_code", "refresh_token"],
  "response_types": ["code"],
  "redirect_uris": ["http://localhost:3000/oauth/callback"],
  "scope": "mcp:use",
  "token_endpoint_auth_method": "none"
}
```

Catatan:

- `redirect_uris` wajib diisi, minimal 1 dan maksimal 10.
- Callback `http://localhost:<port>/...` dan `http://127.0.0.1:<port>/...` didukung untuk aplikasi desktop/CLI.
- Client hasil DCR adalah **public client**: tidak ada `client_secret`.
- DCR otomatis memberi scope `mcp:use`.
- Jangan mendaftar ulang setiap kali connect; simpan `client_id`.

### 5.3 Authorization + PKCE

Buka URL berikut di browser:

```text
https://erp.example.com/oauth/authorize
  ?client_id=<client_id>
  &redirect_uri=<redirect_uri>
  &response_type=code
  &scope=mcp:use
  &state=<state_acak>
  &code_challenge=<S256_challenge>
  &code_challenge_method=S256
```

Ketentuan:

- Gunakan PKCE `S256`.
- `state` harus dibuat acak dan diverifikasi saat callback.
- `redirect_uri` harus sama persis dengan yang didaftarkan.
- Jika `scope` tidak dikirim, server tetap memberi default `mcp:use`.
- User harus login dan menyetujui consent.

Setelah disetujui, browser diarahkan ke:

```text
<redirect_uri>?code=<authorization_code>&state=<state>
```

### 5.4 Tukar code dengan token

```http
POST https://erp.example.com/oauth/token
Content-Type: application/x-www-form-urlencoded
```

Body:

```text
grant_type=authorization_code
&client_id=<client_id>
&redirect_uri=<redirect_uri>
&code=<authorization_code>
&code_verifier=<pkce_verifier>
```

Untuk public client tidak perlu `client_secret`.

Contoh respons:

```json
{
  "token_type": "Bearer",
  "expires_in": 28800,
  "access_token": "<access_token>",
  "refresh_token": "<refresh_token>"
}
```

Access token berlaku 8 jam. Refresh token berlaku 30 hari.

### 5.5 Refresh token

```http
POST https://erp.example.com/oauth/token
Content-Type: application/x-www-form-urlencoded
```

Body:

```text
grant_type=refresh_token
&client_id=<client_id>
&refresh_token=<refresh_token>
```

### 5.6 Panggil MCP

```http
POST https://erp.example.com/mcp
Authorization: Bearer <access_token>
Content-Type: application/json
Accept: application/json, text/event-stream
```

Contoh body `tools/list`:

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/list",
  "params": {}
}
```

Contoh body `tools/call`:

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/call",
  "params": {
    "name": "formulas",
    "arguments": {
      "status": "release",
      "page": 1,
      "per_page": 10
    }
  }
}
```

Endpoint MCP hanya menerima `POST`. `GET` atau `DELETE` akan mengembalikan `405 Method Not Allowed`.

---

## 6. Client yang tidak mendukung DCR

Jika client belum mendukung Dynamic Client Registration, admin bisa mendaftarkan client secara manual melalui Passport, lalu memberikan `client_id` dan `client_secret` (jika confidential) kepada pemilik aplikasi.

Syarat client manual:

- Grant type: `authorization_code`
- Redirect URI: callback aplikasi
- Scope: `mcp:use`
- PKCE: didukung
- Jika public client: tidak memakai secret

Untuk client yang memakai custom URI scheme (misalnya `cursor://`, `vscode://`), admin harus menambahkan scheme tersebut ke `config/mcp.php` pada bagian `custom_schemes`. Saat ini daftar tersebut kosong.

---

## 7. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| `401 Unauthorized` saat memanggil MCP | Belum login, token hilang, atau token kedaluwarsa | Jalankan ulang `opencode mcp auth erp-global` atau refresh token |
| `403 The access token is missing the mcp:use scope` | Token tidak memiliki scope MCP | Gunakan DCR, atau pastikan client manual memiliki scope `mcp:use` |
| `403 User account is inactive` | Akun ERP tidak aktif | Minta admin mengaktifkan akun |
| `403 You do not have permission to view formulas` | User tidak punya akses formula | Minta admin memberikan `view formulas` + permission status, atau `monitoring formulas` |
| `403 You do not have permission to view ...` pada modul lain | User tidak punya permission modul tersebut | Berikan permission sesuai modul, misalnya `view procedures` atau `view stability` |
| Tool modul tidak muncul di `tools/list` | User tidak punya permission modul tersebut | Cek `whoami.module_access`; tool memang tidak didaftarkan tanpa permission |
| `403 This OAuth client is not allowed...` | `MCP_ALLOWED_CLIENT_IDS` diisi dan client tidak ada di daftar | Tambahkan client ID atau kosongkan allowlist |
| `405 Method Not Allowed` | Memanggil MCP dengan `GET`/`DELETE` | Gunakan `POST` |
| `invalid_redirect_uri` | Callback tidak valid atau domain tidak diizinkan | Gunakan `http/https`, localhost, atau minta admin menambah domain/scheme |
| `429 Too Many Requests` | Melebihi rate limit | Tunggu lalu coba lagi |
| `formulas` kosong | Tidak ada data yang cocok atau user tidak punya status yang boleh dilihat | Cek `whoami`: `formula_access` harus `formula`/`monitoring` dan `allowed_formula_statuses` tidak kosong |
| `sample_requests` kosong | Tidak ada data yang cocok, company scope tidak cocok, atau status `new` tidak dibuat oleh RND/R&D | Cek `whoami.module_access.sample_requests`, company user, dan `status_filter` |
| `Page ... is outside the allowed window` | Halaman melewati batas `250` baris | Persempit `search`/filter, jangan lanjutkan nomor halaman |
| Browser tidak terbuka saat auth | Lingkungan headless/SSH | Salin URL authorization dari terminal ke browser, atau gunakan port forwarding |
| Sertifikat TLS ditolak | Sertifikat lokal/self-signed belum dipercaya | Percayakan sertifikat di OS/client; jangan matikan verifikasi TLS di production |
| OpenCode tidak menemukan server | URL salah atau server tidak bisa diakses | Cek `opencode mcp debug erp-global` dan pastikan URL MCP benar |

### Cek cepat server

```bash
curl -i https://erp.example.com/.well-known/oauth-authorization-server
curl -i https://erp.example.com/.well-known/oauth-protected-resource/mcp
```

### Cek cepat DCR

```bash
curl -X POST https://erp.example.com/oauth/register \
  -H "Content-Type: application/json" \
  -d '{"client_name":"Test Client","redirect_uris":["http://localhost:3000/oauth/callback"]}'
```

Di PowerShell, gunakan `Invoke-RestMethod` atau simpan body JSON ke file agar quoting tidak bermasalah.

---

## 8. Catatan keamanan

- MCP server ini **read-only**; tidak ada tool untuk membuat, mengubah, atau menghapus data.
- Setiap tool modul hanya tersedia jika user memiliki permission modul tersebut.
- Data formula tidak difilter per company. Berikan akses hanya kepada user yang berwenang.
- Data sample request dan request pending dibatasi berdasarkan company user; role `Super Admin` dan `IT Raycorp` tidak dibatasi.
- Data CRM (customer, customer contact, brand) dibatasi berdasarkan company user melalui sales PIC; product dan kategori produk mengikuti permission modul.
- Harga PO/invoice pada monitoring product hanya dikembalikan jika user memiliki permission harga terkait.
- URL lampiran stability mengarah ke disk `public` ERP. Hanya user dengan `view stability` yang dapat memperoleh URL tersebut melalui MCP, tetapi URL itu sendiri tidak memiliki proteksi login tambahan. Jangan menyebarkan URL file ke pihak yang tidak berwenang.
- Token share publik stability tidak dikembalikan oleh MCP karena link tersebut dapat dipakai untuk upload; MCP hanya menampilkan status `has_share_link`.
- Jangan membagikan `access_token` atau `refresh_token`.
- Token hanya boleh dikirim melalui header `Authorization: Bearer`, bukan query string.
- Halaman consent menampilkan aplikasi yang meminta akses. Periksa nama aplikasi sebelum menyetujui.
- Access token berlaku 8 jam; refresh token 30 hari. Gunakan logout/revoke jika perangkat berpindah tangan.
- DCR saat ini terbuka untuk client yang bisa mencapai server. Untuk production, admin sebaiknya:
  - Mengganti `redirect_domains => ['*']` dengan domain yang tepercaya.
  - Menambahkan `http://localhost` dan `http://127.0.0.1` hanya jika client desktop/CLI memang dibutuhkan.
  - Menghapus client OAuth yang tidak dipakai.
  - Mempertimbangkan allowlist `MCP_ALLOWED_CLIENT_IDS` jika memakai client manual.
  - Memastikan ERP hanya diakses melalui HTTPS dengan sertifikat tepercaya.

---

## 9. Audit log

Setiap aktivitas MCP dicatat ke `storage/logs/laravel.log` dengan prefix `MCP_AUDIT`. Event yang dicatat:

| Event | Kapan dicatat |
|---|---|
| `mcp.request` | Setiap request ke `/mcp`, termasuk request tanpa token, `initialize`, `tools/list`, `tools/call`, dan notifikasi |
| `mcp.oauth_register` | Setiap registrasi client baru melalui `/oauth/register` |
| `mcp.token_issued` | Setiap access token OAuth dengan scope `mcp:use` diterbitkan |

Field utama:

- Identitas: `user_id`, `user_email`, `oauth_client_id`, `ip`, `user_agent`
- Aktivitas: `kind`, `route`, `jsonrpc_calls`, `tools`, `arguments`, `status`
- Performa: `duration_ms`, `cpu_ms`, `memory_peak_mb`, `db_queries`, `db_time_ms`, `slowest_query`
- Hasil: `response` (ringkasan, bukan seluruh data), `flags`, `exception` jika ada error
- Korelasi: `request_id`, `started_at`, `logged_at`

Argumen tool dipotong setelah 2.000 karakter. SQL terpotong setelah 500 karakter. Teks response dipotong setelah 1.000 karakter. Access token dan refresh token tidak pernah ditulis ke log.

Contoh membaca log:

```bash
tail -f storage/logs/laravel.log | grep MCP_AUDIT
```

PowerShell:

```powershell
Get-Content storage\logs\laravel.log -Wait -Tail 50 | Select-String MCP_AUDIT
```

Filter tool tertentu:

```powershell
Select-String -Path storage\logs\laravel.log -Pattern '"tool":"formulas"'
```

Flag yang perlu diperhatikan:

| Flag | Arti |
|---|---|
| `auth_denied` | Request ditolak karena belum login, token tidak punya scope, atau akun tidak aktif |
| `rate_limited` | Request terkena rate limit |
| `all_statuses` | AI meminta `status=all` secara eksplisit pada `formulas` mode daftar |
| `max_page_size` | AI meminta `per_page` melebihi batas (`25`) |
| `page_window_exceeded` | AI meminta halaman di luar jendela `250` baris |
| `many_queries` | Jumlah query melewati ambang batas |
| `slow_db` | Total waktu query melewati ambang batas |
| `slow_request` | Durasi request melewati ambang batas |
| `high_memory` | Kenaikan memori melewati ambang batas |
| `large_request` / `large_response` | Ukuran request/response besar |
| `tool_error` | Tool mengembalikan error |

Ambang batas dapat diatur melalui environment:

```env
MCP_AUDIT_ENABLED=true
MCP_AUDIT_MANY_QUERIES=50
MCP_AUDIT_SLOW_DB_MS=1000
MCP_AUDIT_SLOW_REQUEST_MS=5000
MCP_AUDIT_HIGH_MEMORY_MB=64
MCP_AUDIT_LARGE_RESPONSE_KB=1024
```

Untuk menonaktifkan audit sementara, set `MCP_AUDIT_ENABLED=false`, lalu jalankan `php artisan config:clear`.

---

## 10. Checklist admin

1. Pastikan migrasi OAuth sudah dijalankan, termasuk kolom `scopes` pada `oauth_clients`.
2. Pastikan `APP_URL` sesuai URL publik ERP.
3. Atur `config/mcp.php`:
   - `redirect_domains`
   - `custom_schemes` (jika ada client desktop dengan custom scheme)
   - `allowed_client_ids` melalui `MCP_ALLOWED_CLIENT_IDS` (opsional)
4. Atur `MCP_RATE_LIMIT` jika perlu (default 30/menit).
5. Atur `MCP_MAX_PER_PAGE` (default 25) dan `MCP_MAX_ROWS` (default 250) untuk pagination guard.
6. Jalankan `php artisan optimize:clear` setelah mengubah konfigurasi.
7. Uji metadata OAuth dan endpoint MCP.
8. Pastikan user yang akan memakai MCP sudah memiliki permission modul yang dibutuhkan: formula (`view formulas` + permission status, atau `monitoring formulas`), `view formula specifications`, `view procedures`, `view formulation verification`, `view rnd expired products`, `view stability`, `view pending requests`, permission sample request, dan/atau permission master data (`view companies`, `view divisions`, `view employees`, `view users`, `view suppliers`, `view ingredient master`, `view ingredient functions`, `view ingredients technical`, `view products`, `view product categories`, `view customers`, `view customer contacts`, `view brands`).
9. Periksa `storage/logs/laravel.log` secara berkala untuk event `MCP_AUDIT`, terutama flag `auth_denied`, `max_page_size`, `page_window_exceeded`, `many_queries`, dan `slow_request`.

---

## 11. Batasan

- Tersedia data RND (formula, spesifikasi, prosedur, verifikasi formulasi, expired product, stability, request pending, sample request) dan master data ERP (company, divisi, karyawan, user, supplier, ingredient, product, kategori produk, customer, customer contact, brand).
- Tidak ada akses ke modul transaksi lain melalui MCP ini, kecuali ringkasan PO/invoice yang tampil pada monitoring product.
- Tidak ada operasi tulis.
- Tidak ada API key authentication; autentikasi harus OAuth.
- Data formula tidak difilter berdasarkan company; data sample request, request pending, dan CRM dibatasi berdasarkan company user.
- Status formula dan akses modul mengikuti permission user; user dengan `monitoring formulas` melihat semua status formula.
- Lampiran stability dikembalikan sebagai metadata dan URL file, bukan isi biner. Untuk melihat gambar, buka `url` yang dikembalikan. Lampiran product/legal hanya dikembalikan sebagai flag `has_attachment` atau nama file.
- Maksimal `per_page` adalah 25 dan maksimal `250` baris per kombinasi filter.
- Pertanyaan jumlah dijawab lewat `formulas` dengan `group_by`/`count_only` atau `count_only`/`count_by` pada tool lain (SQL `COUNT`/`GROUP BY`), bukan dengan scan seluruh baris. Batas grup agregasi adalah 50.
- Monitoring product membatasi detail 100 baris, history legal 25 baris, 25 PO, dan 10 invoice per PO.
- MCP ditujukan untuk pencarian terarah, bukan export/bulk scan seluruh data.
