<?php
require 'koneksi.php';
$db = koneksi();

echo "=== LAPORAN PERUBAHAN SYNC STOK (Reserve #3155 - #3243) ===\n\n";

$rows = $db->query("SELECT r.id, r.stock_id, r.qty_number, r.referensi_product, r.product_id,
    r.ppic_material_check_id, r.keterangan, r.reference_no,
    s.batch_number, im.name master, m.id m_id, m.converted_qty
  FROM t_stock_reserve r
  LEFT JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  LEFT JOIN t_stock_movement m ON m.stock_reserve_id=r.id
  WHERE r.id BETWEEN 3155 AND 3243
  ORDER BY r.ppic_material_check_id, r.id")->fetchAll();

$byCheck = [];
foreach ($rows as $r) $byCheck[$r['ppic_material_check_id']][] = $r;

foreach ($byCheck as $checkId => $list) {
    // Product name check
    $chk = $db->query("SELECT COALESCE(CONCAT(b.brand_name,' '),'') p_full, p.name p_name
      FROM t_ppic_material_check c
      LEFT JOIN t_purchase_orders_items poi ON poi.id=c.po_item_id
      LEFT JOIN m_products p ON p.id=poi.product_id
      LEFT JOIN m_brand b ON b.id=p.brand_id
      WHERE c.id=$checkId")->fetch();
    $product = trim(($chk['p_full']??'').($chk['p_name']??'-'));
    $totalQty = 0; $movCount = 0;
    foreach ($list as $r) { $totalQty += (float)$r['qty_number']; if ($r['m_id']) $movCount++; }

    echo "Check #$checkId — $product\n";
    printf("  Reserve dibuat: %d | Total qty: %s | Movement ter-link: %d\n",
        count($list), round($totalQty,3), $movCount);
    foreach ($list as $r) {
        printf("    #R%-5s %-26s stock=%-5s %-12s qty=%-10s mov#%-5s ref='%s'\n",
            $r['id'], mb_substr($r['master']??'-',0,24), $r['stock_id'], $r['batch_number']??'-',
            $r['qty_number'], $r['m_id']??'-', $r['reference_no']??'-');
    }
    echo "\n";
}

// Global summary
$totalRes = count($rows);
$totalMov = 0; $totalQty = 0;
$checks = 0;
foreach ($byCheck as $ck => $list) { $checks++; foreach ($list as $r) { if ($r['m_id']) $totalMov++; $totalQty += (float)$r['qty_number']; } }

echo "=====================================================\n";
printf("Total check dipengaruhi  : %d\n", $checks);
printf("Total reserve dibuat     : %d\n", $totalRes);
printf("Total movement ter-link  : %d\n", $totalMov);
printf("Total qty reserve        : %s\n", round($totalQty,3));

echo "\n=== DETAIL YANG TIDAK BISA DISYNC (12 movement manual tersisa) ===\n";
$leftover = $db->query("SELECT m.id, m.reference_no, m.stock_id, m.converted_qty, m.transaction_date,
    it.ingredient_master_id AS mid, im.name
  FROM t_stock_movement m
  JOIN t_stock s ON s.id=m.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE m.movement_type='Keluar' AND m.stock_reserve_id IS NULL
    AND m.reference_no IN (SELECT DISTINCT pi.batch_no FROM t_production_items pi)
    AND it.ingredient_master_id IS NOT NULL
  ORDER BY m.reference_no, m.id")->fetchAll();
foreach ($leftover as $m) {
    // cari check utk batch ini
    $cp = $db->query("SELECT ppi.check_id FROM t_production_po_items ppi
      JOIN t_production p ON p.id=ppi.production_id
      JOIN t_production_items pi ON pi.production_id=p.id
      WHERE pi.batch_no='".addslashes($m['reference_no'])."' GROUP BY ppi.check_id")->fetchAll();
    $cIds = implode(',', array_map(fn($x)=>$x['check_id'], $cp));
    printf("  mov#%-5s ref='%-10s' %-26s qty=%-9s mid=%-5s => check %s\n",
        $m['id'], $m['reference_no'], mb_substr($m['name']??'-',0,24), $m['converted_qty'],
        $m['mid'], $cIds ?: '-');
}
echo "(alasan: ingredient sudah punya reserve / master id tidak cocok dgn formula)\n";