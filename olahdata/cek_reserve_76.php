<?php
require 'koneksi.php';
$db = koneksi();

$checkId = 76;

$sql = "SELECT d.id, d.ingredient_master_id, d.supplier_id, d.qty_kebutuhan, d.percentage,
               d.stock_reserve_id, d.pr_item_id, d.status_ketersediaan,
               im.name AS bahan,
               s.supplier_name,
               r.status AS reserve_status, r.converted_qty AS reserve_qty, r.referensi_product,
               st.batch_number, st.qty_available AS stok_available, st.qty_total
        FROM t_ppic_material_check_detail d
        LEFT JOIN m_ingredient_master im ON im.id = d.ingredient_master_id
        LEFT JOIN m_supplier s ON s.id = d.supplier_id
        LEFT JOIN t_stock_reserve r ON r.id = d.stock_reserve_id
        LEFT JOIN t_stock st ON st.id = r.stock_id
        WHERE d.check_id = $checkId
        ORDER BY d.id ASC";

$rows = $db->query($sql)->fetchAll();

echo "=== DETAIL MATERIAL CHECK #76 (status reserve) ===\n";
foreach ($rows as $r) {
    printf("#%-5s | %-34s | %-24s | %-6s%% | keb=%-10s | reserve=%-5s | res_status=%-10s | res_qty=%-10s | pr_item=%-5s | %s\n",
        $r['id'], mb_substr($r['bahan'] ?? '-', 0, 32), mb_substr($r['supplier_name'] ?? '-', 0, 22),
        $r['percentage'], $r['qty_kebutuhan'],
        $r['stock_reserve_id'] ?? '-', $r['reserve_status'] ?? '-', $r['reserve_qty'] ?? '-',
        $r['pr_item_id'] ?? '-', $r['status_ketersediaan']);
}

echo "\n=== RESERVE (t_stock_reserve) utk check 76 ===\n";
$reserves = $db->query("SELECT * FROM t_stock_reserve WHERE ppic_material_check_id = $checkId ORDER BY id")->fetchAll();
foreach ($reserves as $r) {
    printf("id=%s | status=%-10s | conv_qty=%-10s | stock_id=%s | item_id=%s | product=%s | batch=%s\n",
        $r['id'], $r['status'], $r['converted_qty'], $r['stock_id'], $r['product_id'] ?? '-', $r['referensi_product'] ?? '-', $r['reference_no'] ?? '-');
}

echo "\n=== Pivot: detail yang punya reserve (booked/turun) vs tidak ===\n";
$booked = array_filter($rows, fn($r) => !is_null($r['stock_reserve_id']));
$notBooked = array_filter($rows, fn($r) => is_null($r['stock_reserve_id']));
echo "Ada reserve (booked): " . count($booked) . "\n";
echo "Tanpa reserve (belum): " . count($notBooked) . "\n\n";

echo "--- BELUM DITURUNKAN / BELUM DIBOOKING ---\n";
foreach ($notBooked as $r) {
    printf("  #%s | %s | keb=%s gr | status=%s\n", $r['id'], $r['bahan'], $r['qty_kebutuhan'], $r['status_ketersediaan']);
}

echo "\n--- SUDAH DIBOOKING / DITURUNKAN ---\n";
foreach ($booked as $r) {
    $sent = $r['reserve_status'] === 'Consumed' ? 'DITURUNKAN' : $r['reserve_status'];
    printf("  #%s | %s | reserve=%s | res_qty=%s | %s\n", $r['id'], $r['bahan'], $r['stock_reserve_id'], $r['reserve_qty'], $sent);
}