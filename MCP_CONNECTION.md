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
| `list_formulas` | Formula | `search`, `status`, `page`, `per_page` | Menampilkan daftar formula |
| `count_formulas` | Formula | `group_by`, `status`, `year`, `date_from`, `date_to`, `person`, `person_field`, `formulator_id`, `operator_id`, `creator_id`, `customer_id`, `brand_id`, `sample_request_id`, `count_limit` | Menghitung formula dengan SQL `COUNT`/`GROUP BY` tanpa scan baris |
| `get_formula` | Formula | `formula_id` | Menampilkan detail formula dan komposisi; prosedur hanya disertakan jika user punya `view procedures` |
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
| `list_sample_requests` | Sample request | `search`, `status_filter`, `customer_filter`, `brand_filter`, `date_from`, `date_to`, `page`, `per_page` | Menampilkan sample request sesuai mode akses user |
| `get_sample_request` | Sample request | `sample_request_id` | Menampilkan detail satu sample request, termasuk referensi warna dan relasi kemasan |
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
- User tanpa `view formula specifications` tidak dapat memanggil tool spesifikasi, meskipun memiliki akses formula.
- `get_formula` tetap dapat dipakai tanpa `view procedures`, tetapi `procedures` bernilai `null` dan `procedures_restricted` bernilai `true`.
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

Untuk pertanyaan seperti "berapa banyak formula Salwa sebagai formulator tahun ini", jangan membuka `list_formulas` halaman demi halaman. Gunakan agregasi database:

| Kebutuhan | Cara |
|---|---|
| Jumlah total dengan filter | `count_formulas` dengan `group_by=total` |
| Jumlah per formulator/operator/creator | `count_formulas` dengan `group_by=formulator`/`operator`/`creator` |
| Sekaligus formulator + operator + creator untuk satu nama | `count_formulas` dengan `group_by=role` dan `person` |
| Jumlah per status/tahun/bulan/customer/brand/product | `count_formulas` dengan `group_by` terkait |
| Jumlah data dengan filter | `count_only=true` pada semua tool `list_*` |
| Jumlah master data per kolom | `count_by=<kolom>` pada tool master data `list_*` |

Contoh:

```text
Berapa banyak formula Salwa sebagai formulator pada 2026?
→ count_formulas(year=2026, person="salwa", person_field="formulator", group_by="total")

Salwa jadi formulator, operator, dan creator masing-masing berapa?
→ count_formulas(year=2026, person="salwa", group_by="role")

Jumlah formula Salwa per bulan tahun ini?
→ count_formulas(year=2026, person="salwa", person_field="formulator", group_by="month")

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

### Parameter `list_formulas`

| Parameter | Tipe | Default | Keterangan |
|---|---|---|---|
| `search` | string | - | Mencari `formula_no`, `product_name`, dan nama customer. Kata `inovasi`/`innovation` juga mencocokkan formula inovasi |
| `status` | enum | `all` | `all`, `draft`, `checking`, `release`, `update` |
| `page` | integer | `1` | Halaman, mulai dari 1. Halaman yang melewati batas `max_rows` akan ditolak |
| `per_page` | integer | `10` | Jumlah baris per halaman, maksimal `25` |

Pagination dibatasi agar AI tidak melakukan bulk scan: maksimal `250` baris per kombinasi `search`/`status`, dan maksimal `25` baris per halaman. Jika data yang dicari lebih banyak, persempit `search` atau `status`; jangan menaikkan `per_page` atau melanjutkan nomor halaman di luar batas.

### Parameter `get_formula`

| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `formula_id` | integer | Ya | ID formula yang didapat dari `list_formulas` |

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
| `list_sample_requests` | `status_filter` | `all`, `new`, `pending`, `release`, `reject`, `cancel`, `hold` |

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
    "name": "list_formulas",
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
| `list_formulas` kosong | Tidak ada data yang cocok atau user tidak punya status yang boleh dilihat | Cek `whoami`: `formula_access` harus `formula`/`monitoring` dan `allowed_formula_statuses` tidak kosong |
| `list_sample_requests` kosong | Tidak ada data yang cocok, company scope tidak cocok, atau status `new` tidak dibuat oleh RND/R&D | Cek `whoami.module_access.sample_requests`, company user, dan `status_filter` |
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
Select-String -Path storage\logs\laravel.log -Pattern '"tool":"list_formulas"'
```

Flag yang perlu diperhatikan:

| Flag | Arti |
|---|---|
| `auth_denied` | Request ditolak karena belum login, token tidak punya scope, atau akun tidak aktif |
| `rate_limited` | Request terkena rate limit |
| `all_statuses` | AI meminta `status=all` secara eksplisit pada `list_formulas` |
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
- Pertanyaan jumlah dijawab lewat `count_formulas` atau `count_only`/`count_by` (SQL `COUNT`/`GROUP BY`), bukan dengan scan seluruh baris. Batas grup agregasi adalah 50.
- Monitoring product membatasi detail 100 baris, history legal 25 baris, 25 PO, dan 10 invoice per PO.
- MCP ditujukan untuk pencarian terarah, bukan export/bulk scan seluruh data.
