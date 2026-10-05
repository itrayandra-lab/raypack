<?php
require 'koneksi.php';
$db = koneksi();

$CHECK_ID = 76;

echo "=== 1. Reserve saat ini (check 76) ===\n";
$reserves = $db->query("SELECT r.id, r.status, r.qty_number, r.converted_qty, r.stock_id, r.ppic_material_check_id, s.batch_number, im.name master
  FROM t_stock_reserve r JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.ppic_material_check_id=$CHECK_ID ORDER BY r.id")->fetchAll();
foreach ($reserves as $r) {
    printf("  #%-5s %-10s %-12s stock=%-5s %-14s check_id=%s %s\n",
        $r['id'], $r['status'], $r['converted_qty'], $r['stock_id'], $r['batch_number']??'-', $r['ppic_material_check_id'], mb_substr($r['master']??'-',0,28));
}

echo "\n=== 2. Movements manual (ref=0926 025, Keluar, no stock_reserve_id) ===\n";
$movs = $db->query("SELECT m.id, m.converted_qty, m.reference_no, m.stock_reserve_id, m.notes, s.batch_number, im.name master
  FROM t_stock_movement m JOIN t_stock s ON s.id=m.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE m.movement_type='Keluar' AND DATE(m.transaction_date)='2026-09-15' AND m.reference_no IN ('0926 025','0925 025') ORDER BY m.id")->fetchAll();
foreach ($movs as $m) {
    printf("  #%-5s %-10s stock_reserve_id=%-6s ref=%-9s %s\n",
        $m['id'], $m['converted_qty'], $m['stock_reserve_id']??'NULL', $m['reference_no'], mb_substr($m['master']??'-',0,28));
}

echo "\n=== 3. Detail rows check 76 ===\n";
$details = $db->query("SELECT d.id, d.ingredient_master_id, d.qty_kebutuhan, d.status_ketersediaan, d.stock_reserve_id, im.name master
  FROM t_ppic_material_check_detail d
  LEFT JOIN m_ingredient_master im ON im.id=d.ingredient_master_id
  WHERE d.ppic_material_check_id=$CHECK_ID ORDER BY d.id")->fetchAll();
foreach ($details as $d) {
    printf("  #%-5s %-30s kebutuhan=%-12s status=%-10s stock_reserve_id=%s\n",
        $d['id'], mb_substr($d['master']??'-',0,28), $d['qty_kebutuhan'], $d['status_ketersediaan'], $d['stock_reserve_id']??'NULL');
}

echo "\n=== 4. Stok yang relevan ===\n";
foreach ([17, 1104, 628, 296, 1106, 411, 628, 1092] as $sid) {
    $s = $db->query("SELECT id, batch_number, qty_available, qty_reserved FROM t_stock WHERE id=$sid")->fetch();
    if ($s) printf("  stock=%-5s %-14s avail=%-12s reserved=%-12s\n", $s['id'], $s['batch_number'], $s['qty_available'], $s['qty_reserved']);
}

echo "\n=== 5. Contoh non-manual reserve (consumed, check 76) ===\n";
$ex = $db->query("SELECT r.id, r.status, r.converted_qty, r.stock_id, s.batch_number, im.name master
  FROM t_stock_reserve r JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.ppic_material_check_id=$CHECK_ID AND r.status='Consumed' LIMIT 2")->fetchAll();
foreach ($ex as $e) {
    printf("  reserve#%-5s status=%-10s qty=%-12s stock=%-5s %-14s %s\n",
        $e['id'], $e['status'], $e['converted_qty'], $e['stock_id'], $e['batch_number']??'-', mb_substr($e['master']??'-',0,28));
}
echo "\n   → Lihat juga movement yang terkait reserve ini:\n";
foreach ($ex as $e) {
    $mv = $db->query("SELECT id, converted_qty, stock_reserve_id FROM t_stock_movement WHERE stock_reserve_id=" . $e['id'] . " LIMIT 3")->fetchAll();
    foreach ($mv as $m) printf("    mov#%-5s qty=%-12s stock_reserve_id=%s\n", $m['id'], $m['converted_qty'], $m['stock_reserve_id']);
}
