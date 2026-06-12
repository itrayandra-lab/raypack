# AI Prompt — PPIC: Cek Bahan Baku & Cek Kemasan

## Skema Database

### Purchase Order & Item

**t_purchase_orders** — Header PO
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| po_number | varchar(255) | Nomor PO |
| order_number | varchar(10) | Nomor order |
| po_type_id | bigint unsigned [FK] | Tipe PO |
| type | enum('in','out') | Arah PO |
| po_date | date | Tanggal PO |
| customer_id | bigint unsigned [FK] | Customer |
| brand_id | bigint unsigned [FK] | Brand |
| supplier_id | bigint unsigned [FK] | Supplier (jika PO out) |
| po_category | varchar(20) | Kategori: FG / ADMIN / HKI / UJI / HALAL / REG |
| status_order_id | bigint unsigned [FK] | Status workflow |
| created_by | bigint unsigned [FK] | Pembuat PO |
| created_at | timestamp | |
| updated_at | timestamp | |

**t_purchase_orders_items** — Item PO
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| purchase_orders_id | bigint unsigned [FK] | ID PO header |
| product_id | bigint unsigned [FK] | Produk |
| netto | decimal(15,3) | Netto per unit |
| uom_id | bigint unsigned [FK] | Satuan |
| formula_id | bigint unsigned [FK] | Formula terkait |
| description | text | Deskripsi item |
| qty | int | Quantity |
| status_verif | varchar(100) | Status verifikasi formulasi |
| created_at | timestamp | |
| updated_at | timestamp | |

---

### Formula

**t_formula** — Header formula
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| formula_no | varchar(255) | Nomor formula |
| trial_no | varchar(255) | Nomor trial |
| sequence_no | varchar(255) | Nomor urut |
| customer_id | bigint unsigned [FK] | Customer |
| product_name | varchar(255) | Nama produk |
| sales_id | bigint unsigned [FK] | Sales PIC |
| formulator_id | bigint unsigned [FK] | Formulator |
| operator_id | bigint unsigned [FK] | Operator |
| netto | decimal(10,3) | Netto |
| unit | varchar(10) | Satuan |
| total_percentage | decimal(6,3) | Total persentase |
| status | enum('draft','checking','release','update') | Status |
| notes | text | Catatan |
| created_at | timestamp | |
| updated_at | timestamp | |

**t_formula_detail** — Bahan baku per formula
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| formula_id | bigint unsigned [FK] | ID formula |
| phase | varchar(10) | Fase (A/B/C/dll) |
| ingredient_master_id | bigint unsigned [FK] | Bahan baku |
| supplier_id | bigint unsigned [FK] | Supplier |
| function_id | bigint unsigned [FK] | Fungsi bahan |
| percentage | decimal(8,3) | Persentase |
| quantity_weighted | decimal(10,3) | Quantity tertimbang |
| logged_at | timestamp | |
| created_at | timestamp | |
| updated_at | timestamp | |

---

### Master Bahan Baku

**m_ingredient_master** — Master bahan generik
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| name | varchar(255) | Nama bahan |
| cas_number | varchar(255) | CAS number |
| usage_percentage | varchar(255) | Range penggunaan |
| security_statement | text | Pernyataan keamanan |
| dosage_form | varchar(255) | Bentuk sediaan |
| created_at | timestamp | |
| updated_at | timestamp | |

**m_ingredients_technical** — Data teknis bahan per supplier
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| ingredient_code | varchar(10) | Kode bahan |
| ingredient_master_id | bigint unsigned [FK] | Master bahan |
| ingredient_name | varchar(255) | Nama dagang |
| supplier_id | bigint unsigned [FK] | Supplier |
| appearance | varchar(255) | Penampilan |
| odor | varchar(255) | Bau |
| ph_range | varchar(255) | Range pH |
| shelf_life_months | int | Masa simpan (bulan) |
| halal_status | enum('Belum','Halal') | Status halal |
| halal_certification_body | varchar(255) | Lembaga sertifikasi |
| msds_file_path | varchar(500) | File MSDS |
| coa_sample_path | varchar(500) | File COA |
| specification_file_path | varchar(500) | File spesifikasi |
| producer_country | varchar(255) | Negara produsen |
| technical_note | text | Catatan teknis |
| type_stock | enum('gudang','sample') | Tipe stok |
| created_at | timestamp | |
| updated_at | timestamp | |

**m_ingredient_function** — Fungsi bahan
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| function_name | varchar(255) | Nama fungsi |
| function_code | varchar(255) | Kode fungsi |
| description | text | Deskripsi |

---

### PPIC Cek Material

**t_ppic_material_check** — Header cek bahan baku
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| po_id | bigint unsigned [FK] | ID PO |
| po_item_id | bigint unsigned [FK] | ID item PO |
| formula_id | bigint unsigned [FK] | ID formula |
| qty_produksi | decimal(15,3) | Qty produksi |
| netto_produk | decimal(15,3) | Netto per produk |
| overhead_type | enum('Persentase','Nominal','None') | Tipe overhead |
| overhead_value | decimal(10,3) | Nilai overhead |
| total_produksi | decimal(15,3) | Total produksi |
| uom_id | bigint unsigned [FK] | Satuan |
| notes | text | Catatan |
| created_by | bigint unsigned [FK] | Pembuat |
| created_at | timestamp | |
| updated_at | timestamp | |

**t_ppic_material_check_detail** — Detail per bahan baku
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| check_id | bigint unsigned [FK] | ID header check |
| ingredient_master_id | bigint unsigned [FK] | Bahan |
| supplier_id | bigint unsigned [FK] | Supplier di formula |
| original_ingredient_master_id | bigint unsigned | Bahan original (jika substitusi) |
| rnd_approval_status | enum('pending','approved','rejected') | Status approval RND |
| rnd_approval_note | text | Catatan RND |
| rnd_approved_by | bigint unsigned | Approver RND |
| rnd_approved_at | timestamp | Waktu approval |
| formula_detail_id | bigint unsigned [FK] | ID detail formula |
| percentage | decimal(8,3) | Persentase di formula |
| qty_kebutuhan | decimal(15,3) | Qty yg dibutuhkan |
| status_ketersediaan | enum('CUKUP','KURANG') | Status stok |
| selisih_kekurangan | decimal(15,3) | Selisih kekurangan |
| stock_reserve_id | bigint unsigned [FK] | ID reserve stok |
| pr_item_id | bigint unsigned [FK] | ID PR item |
| created_at | timestamp | |
| updated_at | timestamp | |

---

### PPIC Cek Kemasan

**t_ppic_packaging_check** — Header cek kemasan
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| po_id | bigint unsigned [FK] | ID PO |
| po_item_id | bigint unsigned [FK] | ID item PO |
| qty_produksi | decimal(15,3) | Qty produksi |
| netto_produk | decimal(15,3) | Netto per produk |
| overhead_type | enum('Persentase','Nominal','None') | Tipe overhead |
| overhead_value | decimal(10,3) | Nilai overhead |
| total_produksi | decimal(15,3) | Total produksi |
| uom_id | bigint unsigned [FK] | Satuan |
| notes | text | Catatan |
| created_by | bigint unsigned [FK] | Pembuat |
| created_at | timestamp | |
| updated_at | timestamp | |

**t_ppic_packaging_check_detail** — Detail per kemasan
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| check_id | bigint unsigned [FK] | ID header check |
| packaging_type_id | bigint unsigned [FK] | Tipe kemasan |
| supplier_id | bigint unsigned [FK] | Supplier |
| qty_kebutuhan | decimal(15,3) | Qty dibutuhkan |
| status_ketersediaan | enum('CUKUP','KURANG') | Status stok |
| selisih_kekurangan | decimal(15,3) | Selisih kekurangan |
| stock_reserve_id | bigint unsigned [FK] | ID reserve stok |
| pr_item_id | bigint unsigned [FK] | ID PR item |
| created_at | timestamp | |
| updated_at | timestamp | |

---

### Master Kemasan

**m_packaging_type** — Tipe kemasan
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| package_name | varchar(255) | Nama kemasan |
| material_id | bigint unsigned [FK] | Material |
| product_id | bigint unsigned [FK] | Produk |
| item | text | Deskripsi item |
| supplier_id | bigint unsigned [FK] | Supplier |
| netto | decimal(10,2) | Netto |
| uom_id | bigint unsigned [FK] | Satuan |
| material | varchar(255) | Bahan kemasan |
| type | enum('Primary','Secondary','Tertiary','Packaging Features') | Jenis |
| created_at | timestamp | |
| updated_at | timestamp | |

---

### Stok

**t_stock** — Stok gudang
| Field | Type | Keterangan |
|-------|------|------------|
| id | bigint unsigned [PK] | |
| batch_number | varchar(50) | Nomor batch |
| item_type | varchar(50) | Tipe item (ingredient_master / packaging_type) |
| item_id | bigint unsigned | ID item (FK ke ingredient_master / packaging_type) |
| supplier_id | bigint unsigned [FK] | Supplier |
| warehouse_id | bigint unsigned | Gudang |
| warehouses_category | enum('Gudang Bahan Baku','Gudang Bahan Pengemas','Gudang Produk Jadi') | Kategori gudang |
| item_category | varchar(100) | Kategori item |
| uom_id | bigint unsigned [FK] | Satuan |
| qty_total | decimal(15,3) | Total stok |
| qty_available | decimal(15,3) | Stok tersedia |
| qty_reserved | decimal(15,3) | Stok di-reserve |
| status_qc | enum('Check QC','Release','Tolak','Karantina') | Status QC |
| expiry_date | date | Tanggal kadaluarsa |
| date_in | date | Tanggal masuk |
| po_reference | varchar(100) | Referensi PO |
| note | text | Catatan |
| created_at | timestamp | |
| updated_at | timestamp | |
| deleted_at | timestamp | |

---

### Relasi Utama

```
t_purchase_orders
  └── t_purchase_orders_items (purchase_orders_id)
        └── t_formula (id = formula_id)
              ├── t_formula_detail (formula_id) → m_ingredient_master
              │                                      └── m_ingredients_technical (ingredient_master_id)
              │                                            └── t_stock (item_id, item_type='ingredient_master', warehouses_category='Gudang Bahan Baku')
              └── t_bpom_product (formula_id)
                    └── t_bpom_product_packaging (product_id) → m_packaging_type
                                                                   └── t_stock (item_id, item_type='packaging_type', warehouses_category='Gudang Bahan Pengemas')
```

### Supplier

**m_supplier**
| Field | Type |
|-------|------|
| id | bigint unsigned [PK] |
| supplier_name | varchar(255) |
| supplier_code | varchar(255) |
| status | enum('Active','Inactive') |

### UOM

**m_uom**
| Field | Type |
|-------|------|
| id | bigint unsigned [PK] |
| name | varchar(255) |
| symbol | varchar(255) |
