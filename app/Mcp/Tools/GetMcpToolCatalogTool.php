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
                        'name' => 'list_formulas',
                        'description' => 'Daftar formula R&D (filter, pencarian, pagination). Catatan: search tidak mencari sample_request_no.',
                        'parameters' => 'search, status, page, per_page',
                    ],
                    [
                        'name' => 'get_formula',
                        'description' => 'Detail satu formula lengkap dengan komposisi bahan dan prosedur.',
                        'parameters' => 'formula_id',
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
                        'name' => 'list_sample_requests',
                        'description' => 'Daftar semua sample request (R&D & marketing).',
                        'parameters' => 'search, status_filter, customer_filter, brand_filter, date_from, date_to, page, per_page',
                    ],
                    [
                        'name' => 'get_sample_request',
                        'description' => 'Detail satu sample request.',
                        'parameters' => 'sample_request_id',
                    ],
                    [
                        'name' => 'list_pending_formula_requests',
                        'description' => 'Sample request release yang belum memiliki formula.',
                        'parameters' => 'search, page, per_page',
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
                        'name' => 'list_purchase_orders',
                        'description' => 'Daftar PO penjualan (sale side).',
                        'parameters' => 'id, name, q, page, per_page',
                    ],
                    [
                        'name' => 'get_purchase_order',
                        'description' => 'Detail satu PO penjualan.',
                        'parameters' => 'purchase_order_id',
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
