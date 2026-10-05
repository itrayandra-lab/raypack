<?php
require 'koneksi.php';
$db = koneksi();

echo "=== 1. Stok 17 & 1104 sekarang ===\n";
foreach ([17, 1104] as $sid) {
    $s = $db->query("SELECT id, batch_number, qty_total, qty_available, qty_reserved FROM t_stock WHERE id=$sid")->fetch();
    printf("  stock=%s %s total=%s avail=%s reserved=%s\n", $s['id'], $s['batch_number'], $s['qty_total'], $s['qty_available'], $s['qty_reserved']);
}

echo "\n=== 2. Apakah reserve 2296/2785 masih ada? ===\n";
foreach ([2296, 2785] as $rid) {
    $r = $db->query("SELECT id, status, qty_number, ppic_material_check_id FROM t_stock_reserve WHERE id=$rid")->fetch();
    echo $r ? "  reserve#$rid : status={$r['status']} qty={$r['qty_number']} check={$r['ppic_material_check_id']} (MASIH ADA)\n" : "  reserve#$rid : sudah dihapus\n";
}

echo "\n=== 3. Notes movement manual sekarang ===\n";
$ms = $db->query("SELECT id, reference_no, converted_qty, notes FROM t_stock_movement WHERE id IN (4435,4436,4437,4438,4439,4440,4441) ORDER BY id")->fetchAll();
foreach ($ms as $m) printf("  #%-5s ref=%-9s qty=%-10s notes=%s\n", $m['id'], $m['reference_no'], $m['converted_qty'], $m['notes'] ? 'TERISI' : ($m['notes'] === '' ? 'EMPTY' : 'KOSONG'));

echo "\n=== 4. Info check 76 ===\n";
$c = $db->query("SELECT id, po_id, po_item_id, formula_id, total_produksi, qty_produksi, netto_produk, overhead_type, overhead_value, created_by FROM t_ppic_material_check WHERE id=76")->fetch();
foreach ($c as $k => $v) echo "  $k=$v\n";

echo "\n=== 5. Formula detail (kebutuhan per ingredient) ===\n";
$fd = $db->query("SELECT f.ingredient_master_id, f.percentage, im.name master FROM t_formula_detail f LEFT JOIN m_ingredient_master im ON im.id=f.ingredient_master_id WHERE f.formula_id={$c['formula_id']} ORDER BY f.id")->fetchAll();
foreach ($fd as $f) printf("  master_id=%-4s %-6s %-30s\n", $f['ingredient_master_id'], $f['percentage'], mb_substr($f['master'],0,28));

echo "\n=== 6. Produk & PO ===\n";
$poi = $db->query("SELECT product_id, netto FROM t_purchase_orders_items WHERE id={$c['po_item_id']}")->fetch();
echo "  product_id={$poi['product_id']} netto={$poi['netto']}\n";
$po = $db->query("SELECT po_number FROM t_purchase_orders WHERE id={$c['po_id']}")->fetch();
echo "  po_number={$po['po_number']}\n";
$p = $db->query("SELECT b.brand_name, p.name FROM m_products p LEFT JOIN m_brand b ON b.id=p.brand_id WHERE p.id={$poi['product_id']}")->fetch();
echo "  brand={$p['brand_name']} product={$p['name']}\n";

echo "\n=== 7. Users yang sering jadi requester (id, name) ===\n";
foreach ([41, 31] as $uid) {
    $u = $db->query("SELECT id, name FROM users WHERE id=$uid")->fetch();
    echo $u ? "  #{$u['id']} {$u['name']}\n" : "  #$uid NOT FOUND\n";
}

echo "\n=== 8. Check 74 (merge check lain untuk produksi sama?) ===\n";
$c74 = $db->query("SELECT id, po_id, total_produksi, qty_produksi FROM t_ppic_material_check WHERE id=74")->fetch();
if ($c74) printf("  check74: po_id=%s total_produksi=%s qty_produksi=%s\n", $c74['po_id'], $c74['total_produksi'], $c74['qty_produksi']);

echo "\n=== 9. Detail check 76 (sudah ada row per ingredient?) ===\n";
$details = $db->query("SELECT id, ingredient_master_id, stock_reserve_id, status_ketersediaan FROM t_ppic_material_check_detail WHERE check_id=76 ORDER BY id")->fetchAll();
foreach ($details as $d) printf("  d#%-5s master=%s reserve=%s status=%s\n", $d['id'], $d['ingredient_master_id'], $d['stock_reserve_id'] ?? '-', $d['status_ketersediaan']);