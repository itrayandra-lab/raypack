<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * Katalog pencarian tool MCP.
 *
 * Karena daftar tool MCP dapat terpotong di sisi klien (maksimal 100 tool),
 * tool ini mengembalikan katalog lengkap semua tool yang tersedia, dikelompokkan
 * per kategori, agar AI dapat menemukan nama tool yang tepat sebelum memanggilnya.
 */
#[Name('get_mcp_tool_catalog')]
#[Description('Mengembalikan katalog lengkap semua tool MCP yang tersedia, dikelompokkan per kategori, dengan nama tool, deskripsi, dan parameter utama. Gunakan ini untuk menemukan nama tool yang benar sebelum memanggil tool data.')]
#[IsReadOnly]
class GetMcpToolCatalogTool extends Tool
{
    /**
     * @return array<string, mixed>
     */
    public function handle(Request $request): Response|ResponseFactory
    {
        $search = $request->get('search');
        $catalog = $this->getCatalog();

        if ($search !== null && $search !== '') {
            $search = strtolower((string) $search);
            $catalog = array_filter($catalog, function (array $category) use ($search): bool {
                $category['tools'] = array_values(array_filter($category['tools'], function (array $tool) use ($search): bool {
                    return str_contains(strtolower($tool['name']), $search)
                        || str_contains(strtolower($tool['description'] ?? ''), $search)
                        || str_contains(strtolower($tool['category'] ?? ''), $search);
                }));

                return $category['tools'] !== [];
            });
            $catalog = array_values($catalog);
        }

        return Response::structured([
            'total_tools' => array_sum(array_map(fn (array $c) => count($c['tools']), $catalog)),
            'categories' => $catalog,
            'usage_tip' => 'Cari nama tool di katalog ini, lalu panggil tool tersebut dengan parameter yang sesuai. Contoh: jika ingin cek stok bahan baku, gunakan list_raw_material_stocks.',
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()
                ->description('Kata kunci untuk mencari tool (nama tool, deskripsi, atau kategori). Kosongkan untuk menampilkan semua katalog.'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getCatalog(): array
    {
        return [
            [
                'category' => 'Identitas & Akses',
                'tools' => [
                    [
                        'name' => 'whoami',
                        'description' => 'Menampilkan user yang login, role, permission, dan akses modul (module_access).',
                        'parameters' => 'Tidak ada',
                    ],
                ],
            ],
            [
                'category' => 'PPIC - Pengecekan Kebutuhan Bahan Baku',
                'tools' => [
                    [
                        'name' => 'list_ppic_material_checks',
                        'description' => 'Daftar pengecekan kebutuhan bahan baku (PO, formula, status booking).',
                        'parameters' => 'id, po_id, po_item_id, formula_id, uom_id, page, per_page',
                    ],
                    [
                        'name' => 'get_ppic_material_check',
                        'description' => 'Detail satu pengecekan bahan baku: PO, formula, detail bahan, cadangan stok, produksi.',
                        'parameters' => 'ppic_material_check_id',
                    ],
                    [
                        'name' => 'get_ppic_material_check_chain',
                        'description' => 'Rantai lengkap end-to-end: check → PO → customer → product → brand → formula → bahan (stok, kekurangan, booking) → produksi (batch).',
                        'parameters' => 'ppic_material_check_id',
                    ],
                    [
                        'name' => 'list_ppic_material_check_details',
                        'description' => 'Detail bahan per pengecekan: persentase, qty kebutuhan, status ketersediaan, selisih kekurangan.',
                        'parameters' => 'id, check_id, ingredient_master_id, supplier_id, status_ketersediaan, rnd_approval_status, page, per_page',
                    ],
                ],
            ],
            [
                'category' => 'PPIC - Pengecekan Kebutuhan Kemasan',
                'tools' => [
                    [
                        'name' => 'list_ppic_packaging_checks',
                        'description' => 'Daftar pengecekan kebutuhan kemasan (PO, customer, product, brand, formula, status booking).',
                        'parameters' => 'id, po_id, po_item_id, formula_id, uom_id, page, per_page',
                    ],
                    [
                        'name' => 'get_ppic_packaging_check',
                        'description' => 'Detail satu pengecekan kemasan: PO, customer, product, brand, detail tipe kemasan (stok, cadangan), status booking.',
                        'parameters' => 'ppic_packaging_check_id',
                    ],
                ],
            ],
            [
                'category' => 'PPIC - Produksi',
                'tools' => [
                    [
                        'name' => 'list_productions',
                        'description' => 'Daftar produksi: nomor produksi, produk, formula, kategori, mesin, gudang, jumlah item.',
                        'parameters' => 'id, check_id, po_id, product_id, formula_id, category, machine_id, warehouse_id, q, page, per_page',
                    ],
                    [
                        'name' => 'get_production',
                        'description' => 'Detail satu produksi: PO, produk, formula, mesin, gudang, dan item produksi dengan nomor batch.',
                        'parameters' => 'production_id',
                    ],
                    [
                        'name' => 'list_production_items',
                        'description' => 'Item produksi: nomor batch, qty, qty diproduksi, qty tolak, tanggal produksi, expired date, mesin, status.',
                        'parameters' => 'id, production_id, batch_no, uom_id, machine_id, status, q, page, per_page',
                    ],
                ],
            ],
            [
                'category' => 'Warehouse - Stok Bahan Baku (Gudang Bahan Baku)',
                'tools' => [
                    [
                        'name' => 'list_raw_material_stocks',
                        'description' => 'Batch stok bahan baku: nama bahan, supplier, warehouse, UOM, tanggal masuk, expired, qty, status QC, referensi PO.',
                        'parameters' => 'id, name, q, item_id, supplier_id, status_qc, item_category, item_name, source, stock_condition, stock_threshold, date_from, date_to, include_exhausted, page, per_page, count_only, count_by, count_limit',
                    ],
                    [
                        'name' => 'list_raw_material_stock_conditions',
                        'description' => 'Agregat stok per bahan baku: total available, total reserved, jumlah batch, badge kondisi (Habis/Ada Booking/Ready).',
                        'parameters' => 'q, item_id, condition, threshold, page, per_page, count_only',
                    ],
                ],
            ],
            [
                'category' => 'Warehouse - Pembelian Bahan Baku',
                'tools' => [
                    [
                        'name' => 'list_raw_material_purchases',
                        'description' => 'Item PO bahan baku: nomor/tanggal/status PO, supplier, qty dipesan/diterima/sisa, UOM, status penerimaan (receive_status).',
                        'parameters' => 'id, name, q, procurement_order_id, po_number, po_status, supplier_id, item_name, receive_status, date_from, date_to, page, per_page, count_only, count_by, count_limit',
                    ],
                ],
            ],
            [
                'category' => 'Warehouse - Pengeluaran Bahan Baku',
                'tools' => [
                    [
                        'name' => 'list_raw_material_issues',
                        'description' => 'Pengeluaran bahan baku: batch, nama bahan, supplier, qty keluar, UOM, referensi, tanggal, operator, catatan.',
                        'parameters' => 'id, name, q, stock_id, supplier_id, creator_id, item_name, product_id, date_from, date_to, page, per_page, count_only, count_by, count_limit',
                    ],
                ],
            ],
            [
                'category' => 'Warehouse - Stok Bahan Pengemas (Gudang Bahan Pengemas)',
                'tools' => [
                    [
                        'name' => 'list_packaging_stocks',
                        'description' => 'Batch stok bahan pengemas: nama kemasan (brand, produk, kemasan, netto), supplier, UOM, tanggal masuk, expired, qty, status QC, referensi PO.',
                        'parameters' => 'id, name, q, item_id, supplier_id, status_qc, item_category, item_name, source, stock_condition, stock_threshold, date_from, date_to, include_exhausted, page, per_page, count_only, count_by, count_limit',
                    ],
                    [
                        'name' => 'list_packaging_stock_conditions',
                        'description' => 'Agregat stok per tipe kemasan: total available, total reserved, jumlah batch, badge kondisi.',
                        'parameters' => 'q, item_id, condition, threshold, page, per_page, count_only',
                    ],
                ],
            ],
            [
                'category' => 'Warehouse - Pembelian Bahan Pengemas',
                'tools' => [
                    [
                        'name' => 'list_packaging_purchases',
                        'description' => 'Item PO bahan pengemas: nomor/tanggal/status PO, supplier, qty dipesan/diterima/sisa, UOM, status penerimaan.',
                        'parameters' => 'id, name, q, procurement_order_id, po_number, po_status, supplier_id, item_name, receive_status, date_from, date_to, page, per_page, count_only, count_by, count_limit',
                    ],
                ],
            ],
            [
                'category' => 'Warehouse - Pengeluaran Bahan Pengemas',
                'tools' => [
                    [
                        'name' => 'list_packaging_issues',
                        'description' => 'Pengeluaran bahan pengemas: batch, nama kemasan, supplier, qty keluar, UOM, referensi, tanggal, operator, catatan.',
                        'parameters' => 'id, name, q, stock_id, supplier_id, creator_id, item_name, product_id, date_from, date_to, page, per_page, count_only, count_by, count_limit',
                    ],
                ],
            ],
            [
                'category' => 'Stok & Gerakan Stok (Detail per ID)',
                'tools' => [
                    [
                        'name' => 'get_stock',
                        'description' => 'Detail satu stok oleh ID: supplier, warehouse, uom, movements, reserves, COA, sekunder boxes.',
                        'parameters' => 'stock_id',
                    ],
                    [
                        'name' => 'get_stock_reserve',
                        'description' => 'Detail satu cadangan stok oleh ID: stock, requester, uoms.',
                        'parameters' => 'stock_reserve_id',
                    ],
                    [
                        'name' => 'get_stock_movement',
                        'description' => 'Detail satu gerakan stok oleh ID: stock, uoms, creator, reserve, delivery note.',
                        'parameters' => 'stock_movement_id',
                    ],
                    [
                        'name' => 'get_stock_coa',
                        'description' => 'Detail satu COA stok oleh ID.',
                        'parameters' => 'stock_coa_id',
                    ],
                ],
            ],
            [
                'category' => 'Formula & R&D',
                'tools' => [
                    [
                        'name' => 'formulas',
                        'description' => 'Tool tunggal formula R&D: daftar, detail satu formula + komposisi, hitung total/agregat, serta daftar/detail baris komposisi. Filter nama terpisah: product_name, brand_name, customer_name, sales_name, sales_code, formulator_name, operator_name, creator_name, updater_name dengan name_match exact/prefix/contains; sales_name/sales_code adalah company Sales (Marketing) dari sales_id. section=detail untuk baris formula detail; formula_detail_id untuk satu baris. group_by/count_only untuk COUNT SQL.',
                        'parameters' => 'section, formula_id, formula_detail_id, search, product_name, brand_name, customer_name, sales_name, sales_code, formulator_name, operator_name, creator_name, updater_name, name_match, status, count_only, page, per_page, formulator_id, operator_id, creator_id, customer_id, brand_id, sample_request_id, group_by, year, date_from, date_to, person, person_field, count_limit, ingredient_master_id, supplier_id, function_id, phase, count_by, id, name, q',
                    ],
                    [
                        'name' => 'list_formula_specifications',
                        'description' => 'Daftar spesifikasi formula (status: PENDING, PROCESS, FINISH, dll).',
                        'parameters' => 'search, specification_status, page, per_page',
                    ],
                    [
                        'name' => 'get_formula_specification',
                        'description' => 'Detail satu spesifikasi formula.',
                        'parameters' => 'specification_id',
                    ],
                    [
                        'name' => 'list_procedures',
                        'description' => 'Daftar formula yang memiliki prosedur produksi.',
                        'parameters' => 'search, page, per_page',
                    ],
                    [
                        'name' => 'get_procedure',
                        'description' => 'Langkah-langkah prosedur produksi untuk satu formula.',
                        'parameters' => 'formula_id',
                    ],
                    [
                        'name' => 'list_formulation_verifications',
                        'description' => 'Item PO finished good yang memerlukan verifikasi formulasi.',
                        'parameters' => 'search, status, page, per_page',
                    ],
                    [
                        'name' => 'get_formulation_verification',
                        'description' => 'Detail satu item verifikasi formulasi dan riwayat verifikasi.',
                        'parameters' => 'item_id',
                    ],
                ],
            ],
            [
                'category' => 'Sample Request',
                'tools' => [
                    [
                        'name' => 'sample_requests',
                        'description' => 'Tool tunggal sample request: daftar, detail, hitung total, agregat/grafik (per bulan, status, customer, brand, kategori, pembuat, produk), tracking (progress + formula, delivery, feedback, product approval, BPOM), filter by creator/product/category/date/prefix, sales PIC, request_type (RND/non-RND/innovation), has_formula, delivery_status, feedback_status.',
                        'parameters' => 'sample_request_id, group_by, count_only, status_filter, search, request_prefix, customer_filter, customer, brand_filter, brand, category_filter, category, creator_filter, creator, product, type_request, request_source, date_from, date_to, year, month, is_innovation, request_type, sales_pic, sales_pic_filter, has_formula, delivery_status, feedback_status, tracking, include, field, value, field_match, sort_by, sort_dir, count_limit, include_zero_months, page, per_page',
                    ],
                    [
                        'name' => 'sample_deliveries',
                        'description' => 'Tool tunggal Surat Jalan Sampel: daftar/detail header, daftar/detail item, COUNT SQL, dan agregat status/customer/sender (header) atau status/approved/formula/delivery (item). Membutuhkan view delivery notes atau view delivery monitoring. section=header (default) atau section=item.',
                        'parameters' => 'section, sample_delivery_id, sample_delivery_item_id, sj_no, q, search, customer_id, sender_id, status_delivery, delivery_date_from, delivery_date_to, formula_id, unit_id, status_item, is_approved, date_from, date_to, group_by, count_only, count_limit, page, per_page',
                    ],
                    [
                        'name' => 'list_pending_formula_requests',
                        'description' => 'Sample request release yang belum memiliki formula.',
                        'parameters' => 'search, page, per_page',
                    ],
                ],
            ],
            [
                'category' => 'Surat Jalan (Delivery Note)',
                'tools' => [
                    [
                        'name' => 'delivery_notes',
                        'description' => 'Tool tunggal Surat Jalan berbasis PO. section=header = daftar/detail delivery note + company/customer/PO/item/signoff; section=item = item delivery note; section=signoff = riwayat tanda tangan; section=tracking = lacak SJ -> PO -> Invoice per PO (payment_status=belum_lunas menjawab "PO sudah dikirim tapi belum lunas"). COUNT SQL dan agregat GROUP BY per section. Membutuhkan view delivery notes. Menggantikan list_delivery_notes, get_delivery_note, list_delivery_note_items, dan list_delivery_note_signoffs.',
                        'parameters' => 'section, delivery_note_id, delivery_note_item_id, delivery_note_signoff_id, id, sj_no, order_number, company_id, customer_id, po_id, status, category_code, delivery_date_from, delivery_date_to, item_type, product_id, batch_no, role, sign_status, sign_method, signed_by, has_photo, payment_status, has_invoice, po_date_from, po_date_to, po_number, supplier_id, department_id, q, name, search, group_by, count_by, count_only, count_limit, page, per_page',
                    ],
                ],
            ],
            [
                'category' => 'Master Data Umum',
                'tools' => [
                    [
                        'name' => 'list_products',
                        'description' => 'Daftar produk (kategori, brand, status).',
                        'parameters' => 'id, name, q, brand_id, category_id, formulation_id, status, state, page, per_page',
                    ],
                    [
                        'name' => 'get_product',
                        'description' => 'Detail satu produk.',
                        'parameters' => 'product_id',
                    ],
                    [
                        'name' => 'get_product_monitoring',
                        'description' => 'Data monitoring lengkap produk (formulasi, approval, PO, dll.).',
                        'parameters' => 'product_id, section, history_limit',
                    ],
                    [
                        'name' => 'list_suppliers',
                        'description' => 'Daftar pemasok (supplier).',
                        'parameters' => 'id, name, q, status, supplier_type_id, page, per_page',
                    ],
                    [
                        'name' => 'list_customers',
                        'description' => 'Daftar pelanggan / customer.',
                        'parameters' => 'id, name, q, sales_pic_id, page, per_page',
                    ],
                    [
                        'name' => 'get_customer',
                        'description' => 'Detail satu customer.',
                        'parameters' => 'customer_id',
                    ],
                    [
                        'name' => 'list_brands',
                        'description' => 'Daftar brand (merek).',
                        'parameters' => 'id, name, q, customer_id, page, per_page',
                    ],
                    [
                        'name' => 'list_ingredient_masters',
                        'description' => 'Master data bahan (nama, CAS, fungsi).',
                        'parameters' => 'id, name, q, function_id, dosage_form, page, per_page',
                    ],
                    [
                        'name' => 'list_ingredients_technical',
                        'description' => 'Bahan teknis (stock type, halal status, type_stock).',
                        'parameters' => 'id, name, q, supplier_id, ingredient_master_id, halal_status, type_stock, status, page, per_page',
                    ],
                    [
                        'name' => 'list_warehouses',
                        'description' => 'Daftar gudang (type & status).',
                        'parameters' => 'id, name, q, page, per_page',
                    ],
                    [
                        'name' => 'list_uoms',
                        'description' => 'Daftar satuan ukur (kg, L, pcs, dll.).',
                        'parameters' => 'id, name, q, page, per_page',
                    ],
                ],
            ],
            [
                'category' => 'Pembelian & PO',
                'tools' => [
                    [
                        'name' => 'purchase_orders',
                        'description' => 'Tool tunggal PO Internal/PO In (type=in). section=header = daftar/detail PO + item/invoice/signoff; section=item = daftar/detail item; section=finance = 23 laporan penagihan lewat report=<nama> (summary, tanpa invoice, tanpa proforma, proforma belum invoice, outstanding, partial, tracking, history, aging, overdue, supplier/department summary, financial, monthly comparison, deteksi invoice over PO, duplikat, invoice tanpa referensi PO, proforma vs invoice, cancelled, completed tanpa invoice, priority). Finance butuh view purchase order prices. Menggantikan 4 tool PO lama.',
                        'parameters' => 'section, report, as_of_date, date_from, date_to, period, overdue_days, department_id, purchase_order_id, po_number, order_number, customer_id, supplier_id, brand_id, po_source, po_category, status_order_id, status, is_locked, is_import, po_date_from, po_date_to, purchase_order_item_id, purchase_orders_id, product_id, item_type, formula_id, status_notif, status_verif, status_harga, status_pembayaran, status_po_ingredient, status_po_packaging, is_scaleup, q, search, group_by, count_only, count_limit, page, per_page',
                    ],
                    [
                        'name' => 'invoices',
                        'description' => 'Tool tunggal invoice. section=header = daftar/detail invoice + PO/customer/supplier/company/bank/item/pembayaran; section=item = item invoice; section=finance = 20 laporan invoice lewat report=<nama> (summary, list_detail, status_monitoring, outstanding, unpaid, partial_payment, overdue, aging, payment_history, ppn_analysis, pph23_analysis, discount_analysis, dp_analysis, item_analysis, proforma_final_tracking, vs_po_comparison, by_customer_supplier, by_company_bank, validation, financial_report). Alias Indonesia diterima (ringkasan_invoice, sisa_tagihan, belum_bayar, jatuh_tempo, riwayat_pembayaran). Butuh view purchase order price invoice. Menggantikan list_invoices, get_invoice, list_invoice_items, dan get_invoice_item.',
                        'parameters' => 'section, report, as_of_date, date_from, date_to, period, overdue_days, check, status, invoice_id, invoice_no, po_id, po_number, customer_id, supplier_id, department_id, company_id, bank_account_id, type, is_ppn, is_pph23, due_date_from, due_date_to, invoice_item_id, description, q, search, group_by, count_only, count_limit, page, per_page',
                    ],
                    [
                        'name' => 'list_procurement_orders',
                        'description' => 'Daftar PO pengadaan.',
                        'parameters' => 'id, name, q, page, per_page',
                    ],
                    [
                        'name' => 'get_procurement_order',
                        'description' => 'Detail satu PO pengadaan.',
                        'parameters' => 'procurement_order_id',
                    ],
                ],
            ],
            [
                'category' => 'Manajemen Biaya & Harga (Management Price)',
                'tools' => [
                    [
                        'name' => 'management_prices',
                        'description' => 'Tool tunggal halaman Manajemen Biaya: section=price (Harga Produk/raw prices, MOQ, context produk/pengemas/bahan baku), section=hpp (Perhitungan HPP + rincian), section=quotation (Quotation + item + catatan), section=parameter (Parameter Biaya). Mendukung detail per ID, COUNT SQL, dan agregat. Menggantikan list_prices dan get_price.',
                        'parameters' => 'section, price_id, context, context_type, context_id, status, parent_id, currency_code, name, product_name, brand_name, supplier_name, ingredient_name, package_name, name_match, hpp_calculation_id, hpp_no, formula_number, formula_id, customer_id, is_locked, creator_id, date_from, date_to, quotation_id, quotation_no, company_id, approver_id, parameter_id, code, parameter_type, application_stage, is_active, effective_from, effective_to, q, search, group_by, count_only, count_limit, page, per_page',
                    ],
                ],
            ],
            [
                'category' => 'Lainnya (Stabilitas, Expired, BPOM, HKI, dll.)',
                'tools' => [
                    [
                        'name' => 'list_stability_headers',
                        'description' => 'Header uji stabilitas (formula, request, status, minggu).',
                        'parameters' => 'search, is_import, overall_status, formula_id, request_id, page, per_page',
                    ],
                    [
                        'name' => 'list_expired_products',
                        'description' => 'Batch produksi yang sudah melewati tanggal kedaluwarsa.',
                        'parameters' => 'search, filter, page, per_page',
                    ],
                    [
                        'name' => 'list_bpom',
                        'description' => 'Daftar registrasi BPOM.',
                        'parameters' => 'id, name, q, page, per_page',
                    ],
                    [
                        'name' => 'list_hki',
                        'description' => 'Daftar registrasi HKI.',
                        'parameters' => 'id, name, q, page, per_page',
                    ],
                ],
            ],
        ];
    }
}
