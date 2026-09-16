<?php
require 'koneksi.php';
$db = koneksi();

$sql = "SELECT r.id, r.status, r.converted_qty, r.stock_id, s.item_id, s.batch_number,
               i.ingredient_name, s.qty_total, s.qty_available
        FROM t_stock_reserve r
        JOIN t_stock s ON s.id = r.stock_id
        JOIN m_ingredients_technical i ON i.id = s.item_id
        WHERE r.ppic_material_check_id = 76
        ORDER BY r.id";
foreach ($db->query($sql) as $r) {
    printf("res=%s | %-9s | qty=%-10s | stock=%-5s | batch=%-12s | %s\n",
        $r['id'], $r['status'], $r['converted_qty'], $r['stock_id'], $r['batch_number'], $r['ingredient_name']);
}

echo "\nCek apakah ada 2 reserve Pending yang tidak ter-link ke detail:\n";
$sql2 = "SELECT DISTINCT stock_reserve_id FROM t_ppic_material_check_detail WHERE check_id = 76 AND stock_reserve_id IS NOT NULL";
$linked = array_column($db->query($sql2)->fetchAll(), 'stock_reserve_id');
echo "ter-link: " . implode(',', $linked) . "\n";
foreach ($db->query("SELECT id, status, converted_qty FROM t_stock_reserve WHERE ppic_material_check_id = 76") as $r) {
    if (!in_array($r['id'], $linked)) {
        echo "TIDAK ter-link: id={$r['id']} status={$r['status']} qty={$r['converted_qty']}\n";
    }
}