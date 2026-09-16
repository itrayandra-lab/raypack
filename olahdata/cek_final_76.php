<?php
require 'koneksi.php';
$db = koneksi();

echo "=== 1. Reserve baru (3144-3150) lengkap ===\n";
$rs = $db->query("SELECT r.*, s.batch_number, im.name master
  FROM t_stock_reserve r JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.id BETWEEN 3144 AND 3150 ORDER BY r.id")->fetchAll();
foreach ($rs as $r) {
    printf("#%-5s %-26s qty=%-10s stock=%-5s %-12s status=%-9s check=%s ref='%s' product_id=%s\n",
        $r['id'], mb_substr($r['master'],0,24), $r['qty_number'], $r['stock_id'], $r['batch_number'],
        $r['status'], $r['ppic_material_check_id'], $r['reference_no'], $r['product_id']);
}

echo "\n=== 2. Movement manual sekarang ter-link ===\n";
$ms = $db->query("SELECT id, stock_reserve_id, converted_qty, reference_no FROM t_stock_movement
  WHERE id IN (4435,4436,4437,4438,4439,4440,4441) ORDER BY id")->fetchAll();
foreach ($ms as $m) printf("  #%-5s reserve=%-6s qty=%-10s ref=%s\n", $m['id'], $m['stock_reserve_id']??'-', $m['converted_qty'], $m['reference_no']);

echo "\n=== 3. Konsistensi stok (total = avail + reserved) utk stock yg dipakai ===\n";
foreach ([17, 1104, 411, 628, 296, 1106, 1092] as $sid) {
    $s = $db->query("SELECT id, batch_number, qty_total, qty_available, qty_reserved FROM t_stock WHERE id=$sid")->fetch();
    if (!$s) continue;
    $sum = $s['qty_available'] + $s['qty_reserved'];
    printf("  stock=%-5s %-12s total=%-12s avail=%-12s reserved=%-12s sum=%s %s\n",
        $s['id'], $s['batch_number'], $s['qty_total'], $s['qty_available'], $s['qty_reserved'], round($sum,3),
        abs($sum - $s['qty_total']) < 0.01 ? 'OK' : 'CEK!');
}

echo "\n=== 4. Detail t_ppic_material_check_detail status ===\n";
$details = $db->query("SELECT d.id, d.ingredient_master_id, d.qty_kebutuhan, d.stock_reserve_id, im.name master
  FROM t_ppic_material_check_detail d LEFT JOIN m_ingredient_master im ON im.id=d.ingredient_master_id
  WHERE d.check_id=76 AND d.stock_reserve_id IS NOT NULL ORDER BY d.id")->fetchAll();
$withRes = 0;
foreach ($details as $d) { $withRes++; }
echo "  jumlah detail dgn stock_reserve_id terisi: $withRes\n";

echo "\n=== 5. Total qty keluar per ingredient (fisik) vs reserve (alokasi check 76) ===\n";
$rows = $db->query("SELECT s.batch_number, r.qty_number, r.id rno, m.id mov, m.converted_qty,
       im.name master
  FROM t_stock_reserve r
  JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  LEFT JOIN t_stock_movement m ON m.stock_reserve_id=r.id
  WHERE r.id BETWEEN 3144 AND 3150 ORDER BY r.id")->fetchAll();
foreach ($rows as $r) printf("  %-24s reserve#%-5s qty_reserve=%-10s mov#%-5s qty_fisik=%s\n",
    mb_substr($r['master'],0,22), $r['rno'], $r['qty_number'], $r['mov']??'-', $r['converted_qty']??'-');