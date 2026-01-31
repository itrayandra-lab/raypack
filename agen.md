# KNOWLEDGE BASE: STRUKTUR ERP MANUFAKTUR KOSMETIK (R&D & MAKLON)

## 1. STRUKTUR MODUL & MENU
| Modul | Menu Utama | Fungsi Utama |
| :--- | :--- | :--- |
| **Sales & CRM** | Customer, Brand, Sales Order | Kelola Klien Maklon & Kepemilikan Merk |
| **ProDev** | Project Brief, Market Research | Inisiasi konsep produk baru (Request dari Sales) |
| **R&D / PLM** | Formulation, Stabtest, Trial Log | Riset formula, Uji Stabilitas (pH, Viskositas, Fisik) |
| **Regulatory** | BPOM Doc, Halal, MSDS | Manajemen NIE BPOM & Legalitas per Brand |
| **PPIC** | MRP, Scheduling, Work Center | Perencanaan kebutuhan bahan & Jadwal Mesin |
| **Procurement** | Purchase Request, Vendor Audit | Pengadaan bahan baku/kemas sesuai spesifikasi R&D |
| **Inventory** | Batch Tracking, FEFO, Quarantine | Kelola stok per nomor Batch & Tanggal Kedaluwarsa |
| **QC / Lab** | Lab Testing, Retain Sample | Pengujian mutu hasil produksi vs Standar R&D |
| **Production** | Work Order, BPR (Production Record) | Eksekusi produksi massal & pengemasan |

## 2. DAFTAR TABEL DATABASE (LOGICAL SCHEMA)

### A. Master Data
- `m_customer`: Data perusahaan klien.
- `m_brand`: Daftar merk (Relasi: 1 Customer -> Many Brands).
- `m_product`: Master SKU (Bahan Baku, Kemas, Jadi).
- `m_ingredients`: Data kimia (INCI, CAS, Halal ID).
- `m_warehouse`: Lokasi gudang (Raw, R&D, QC, Finish Goods).
- `m_resource`: Kapasitas Mesin & SDM.

### B. R&D & ProDev (Variabel Riset)
- `t_project_dev`: Header project request dari Sales/ProDev.
- `t_formula_master`: Versioning resep (v1, v2, v3).
- `t_formula_detail`: Komposisi persentase bahan kimia.
- `t_stabtest_header`: Parameter uji stabilitas (Durasi & Suhu).
- `t_stabtest_log`: Catatan hasil cek berkala (pH, Warna, Bau, Viskositas).

### C. Planning & Operasional (PPIC & Sales)
- `t_sales_order`: Pesanan klien per SKU & Brand.
- `t_mrp_calculation`: Hasil hitungan kebutuhan bahan baku.
- `t_production_schedule`: Plotting jadwal mesin & tanggal produksi.
- `t_work_order`: Instruksi kerja produksi massal.

### D. Inventory & QC
- `t_stock_batch`: Pemisahan stok berdasarkan nomor Batch & ED.
- `t_stock_mutation`: Log masuk/keluar/transfer barang.
- `t_qc_testing`: Hasil uji lab produksi massal.
- `t_retain_sample`: Log penyimpanan sampel arsip.

### E. Regulatory & Compliance
- `t_bpom_registration`: Data nomor izin edar per Brand & SKU.
- `t_audit_trail`: Log perubahan formula (Siapa, Kapan, Apa yang diubah).

## 3. RELASI & ATURAN BISNIS (BUSINESS RULES)
1. **Ownership:** Produk Jadi (FG) harus terhubung ke `m_brand` dan `m_customer`.
2. **Formula Validation:** `t_work_order` hanya bisa dibuat jika `t_formula_master` berstatus 'Approved' dan `t_stabtest_log` sudah 'Pass'.
3. **Traceability:** Setiap produk keluar harus memiliki `batch_id` untuk pelacakan ke belakang (hingga ke supplier bahan baku).
4. **PPIC Bridge:** PPIC menarik data dari `t_sales_order` (Demand) dan `t_formula_detail` (BOM) untuk membuat `t_work_order`.


DOCUMENTATION: ERP KOSMETIK DATABASE SCHEMA (FULL MODULES)Dokumen ini berisi daftar tabel lengkap, field, dan contoh data untuk sistem ERP Lunaray & Mayklon.1. KELOMPOK MASTER DATA (ORGANISASI & IDENTITAS)Tabel: m_companyidnamacodeaddressnpwpphone1Mayklon SolusiMKYJl. Industri No. 10, Jakarta01.234.567.8-001.000021-555123Tabel: m_division (Master Divisi)iddivision_namecode_div1Marketing & SalesMKT2Product DevelopmentPRODEV3Research & DevelopmentRNDTabel: m_employee (Data Karyawan)fieldtypedescriptionidintPrimary KeysalutationvarcharGelar/Sapaan (Bpk., Ibu, Kak, dsb)employee_idvarcharUnique Employee ID (NIK) *namevarcharNama Lengkap Karyawan *division_idintFK to m_divisioncompany_idintFK to m_companyphonevarcharNomor Telepon KaryawanemailvarcharEmail Karyawanjoin_datedateTanggal BergabungstatusenumActive, Resigned, TerminatedTabel: m_customeridnama_customercode_custemailphonebilling_addresssales_pic_id1CV Beauty GlowingCBGowner@beautyglow.com08123456789Jl. Melati No. 5, Bandung1Note: sales_pic_id merujuk ke sys_user sebagai penanggung jawab internal.Tabel: m_customer_contact (PIC Customer)idcustomer_idsalutationpic_namepositionphoneemailis_primary11IbuSusiBrand Manager0811223344susi@beautyglow.comYesTabel: m_brandidcustomer_idbrand_namebrand_codehaki_numberlogo_path11GlowSkinGSKIDM000123456/assets/logos/glowskin.pngTabel: m_product_categoryidcategory_namecode_catdescription1SkincareSCPerawatan kulit wajahTabel: m_ingredient_functionidfunction_namecode_funcdescription1Active IngredientsACTBahan utama pemberi efekTabel: m_ingredients_technicalidproduct_idinci_namecas_numberchemical_namefunction_id1101Niacinamide98-92-0Pyridine-3-carboxamide1Tabel: m_supplieridsupplier_namecode_suppcategorybank_accountemail1PT Kimia GlobalKGLRaw MaterialMandiri 123-00-999sales@kimiaglobal.comTabel: m_warehouseidcompany_idwh_namecode_whtypelocation11Gudang Utama MayklonGUMRaw MaterialGedung A Lt. 1Tabel: m_resource_machineidmachine_namecode_mcprocess_typemax_cap_kgstatus1Vacuum Emulsifying MixerVEM-01Mixing500Active2. KELOMPOK MANAJEMEN PRODUK & BAHAN (LOGISTIK)Tabel: m_productidsku_codeproduct_namecategory_iduom_idproduct_type101RM-NIA-001Niacinamide Powder1KgRaw MaterialTabel: t_product_complianceidproduct_idis_halalhalal_cert_nohalal_exp_datecoa_file1101YesID0011000012342027-10-20coa_nia_101.pdfTabel: m_packaging_management (Dropdown Kemasan)iditem_namematerialtypecapacityunit1Bottle 20ml AmberGlassPrimary20ml2Box Serum GlossyPaperSecondary-pcsTabel: t_purchase_priceidproduct_idsupplier_idunit_pricecurrencyvalid_until11011250000IDR2026-12-313. KELOMPOK R&D & LABORATORIUMTabel: t_sample_request (Project Brief & Approval Flow)fieldtypedescriptionidintPrimary Keyno_requestvarcharUnique Request Number (e.g. SR/2026/001)customer_idintFK to m_customerbrand_idintFK to m_brandcustomer_pic_idintFK to m_customer_contact (PIC yang request)nama_produkvarcharNama produk yang diinginkantype_idintFK to m_product_category (Type FK)product_purposedtextTujuan produk (e.g. Anti-aging)product_applicationtextProduct Application (e.g. Wajah, Leher)product_categoryvarcharKategori produk spesifikdistribution_channelvarcharKanal distribusi (e.g. Apotek, Online)launch_scheduledateTarget Jadwal LaunchingbenchmarktextProduk referensi kompetitortarget_pricedecimalTarget harga pokok produksiclaimtextKlaim manfaat (e.g. Whitening in 7 days)how_to_usetextCara pemakaianskin_typevarcharJenis kulit targetsediaanvarcharBentuk sediaan (e.g. Gel, Cream, Serum)bahan_aktiftextDaftar bahan aktif yang dimintacolorvarcharWarna sediaanfragrancevarcharWangi/aromanettovarcharIsi bersih (e.g. 30ml, 50gr)primary_pkg_idintFK to m_packaging_managementsecondary_pkg_idintFK to m_packaging_managementnotetextCatatan tambahan Marketingstatusenumpending, prodev_reviewed, rnd_acc, rnd_reject, cancelledcreated_byintFK to sys_user (Marketing/Sales)prodev_notetextKeterangan/Catatan dari tim Prodevrnd_notetextKeterangan/Catatan dari tim R&D saat ACC/Rejectapproved_prodev_byintFK to sys_user (Staff Prodev)approved_rnd_byintFK to sys_user (Manager/Lead R&D)Tabel: t_rd_project (Tracking R&D)idrequest_idscientist_idstart_datetarget_dateproject_status1152026-01-202026-02-20In ProgressTabel: t_formula_headeridproject_idversion_nocode_formulastatustotal_percentage11V1FOR-SER-001-V1Under Stabtest100.00Tabel: t_formula_detailidformula_idproduct_idfunction_idpercentageweight_gramphase1110115.0050.0ATabel: t_lab_trial_logidformula_idtrial_datebatch_size_grnotesresult112026-01-221000Phase A stabilTekstur SesuaiTabel: t_stabtest_headeridformula_idstart_dateend_datemethodtemperature112026-01-252026-04-25Accelerated40CTabel: t_stabtest_logidstab_idperiodph_resultviscositystatus11Week 45.53500 cpsPass4. KELOMPOK PLANNING & OPERASIONALTabel: t_sales_orderidso_numbercustomer_idbrand_idorder_datetotal_qtystatus1SO-MKY-001112026-05-015000ConfirmedTabel: t_mrp_calculationidso_idproduct_idqty_requiredqty_stockqty_shortage1110150.520.030.5Tabel: t_production_scheduleidwork_order_idmachine_idstart_dateend_dateshift1112026-06-012026-06-02Shift 1Tabel: t_work_orderidso_idformula_idqty_batchcode_batchstatus111100B-20260601-01PlannedTabel: t_bom_massidformula_idis_activeeffective_datescale_factor11Yes2026-04-301005. KELOMPOK INVENTORY & QCTabel: t_inventory_batchidproduct_idsupplier_idlot_numberqty_on_handexpiry_date11011LOT-KGL-0095002028-01-01Tabel: t_stock_mutationidcompany_idproduct_idwh_fromwh_toqtyref_no111011210.0WO-001Tabel: t_quarantine_logidbatch_iddate_inreasonstatus112026-01-19Cek HalalReleasedTabel: m_qc_standardidproduct_idparametermin_valmax_valuom1101Assay99.0101.0%Tabel: t_qc_reportidbatch_idtest_dateresult_summarydecisionanalyst112026-01-20PH 5.6PassBudi QCTabel: t_retain_sampleidbatch_idqtystorage_rackexp_date11100grRack-R&D-052028-01-016. KELOMPOK MANUFACTURING & SYSTEMTabel: sys_user (Akun Login)fieldtypedescriptionidintPrimary Keyemployee_idintFK to m_employeeusernamevarcharNama user untuk loginpasswordvarcharHash passwordrole_idintFK to sys_roleis_activebooleanStatus akunTabel: sys_roleidrole_namecode_roledescription1R&D ScientistRND_SCIAkses Formulasi2MarketingMKT_STAFFAkses Sample RequestTabel: sys_audit_trailiduser_idtable_nameactionold_valuenew_value11t_formula_detailUpdate4.005.007. KELOMPOK LOGISTIK (PENGIRIMAN)Tabel: t_delivery_order (Surat Jalan)iddo_numbercompany_idtypecustomer_idstatus1SJ-MKY-00011Sample R&D1ShippedTabel: t_delivery_order_detailiddo_idproduct_idqtyuombatch_id1115Pcs1