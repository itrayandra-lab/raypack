<?php
require 'koneksi.php';
$db = koneksi();

echo "=== A. Reserve Consumed check 76 pola non-manual (detail) ===\n";
foreach ([2293, 2494, 2495] as $rid) {
    $r = $db->query("SELECT * FROM t_stock_reserve WHERE id=$rid")->fetch();
    if (!$r) continue;
    $s = $db->query("SELECT id, batch_number, qty_total, qty_available, qty_reserved FROM t_stock WHERE id={$r['stock_id']}")->fetch();
    echo "reserve#{$r['id']} stock={$r['stock_id']} ({$s['batch_number']}) qty_number={$r['qty_number']} converted_qty={$r['converted_qty']} status={$r['status']}\n";
    echo "  reference_no='{$r['reference_no']}' referensi_product='{$r['referensi_product']}' product_id={$r['product_id']} check_id={$r['ppic_material_check_id']} requester_id={$r['requester_id']}\n";
    echo "  original_uom_id={$r['original_uom_id']} converted_uom_id={$r['converted_uom_id']} original_qty={$r['original_qty']} converted_qty={$r['converted_qty']}\n";
    echo "  keterangan='{$r['keterangan']}'\n";
    $mv = $db->query("SELECT id, transaction_date, stock_id, movement_type, qty_change, original_qty, converted_qty, reference_no, stock_reserve_id, notes, created_by FROM t_stock_movement WHERE stock_reserve_id=$rid")->fetchAll();
    foreach ($mv as $m) {
        echo "  -> movement#{$m['id']} date={$m['transaction_date']} stock={$m['stock_id']} type={$m['movement_type']} qty_change={$m['qty_change']} conv_qty={$m['converted_qty']} ref='{$m['reference_no']}' notes='" . ($m['notes'] ? 'ADA' : 'NULL') . "' created_by={$m['created_by']}\n";
    }
    echo "\n";
}

echo "=== B. Stok per ingredient manual (cari data stock yang dipakai movement manual) ===\n";
$moves = $db->query("SELECT id, stock_id, qty_change, converted_qty FROM t_stock_movement WHERE movement_type='Keluar' AND DATE(transaction_date)='2026-09-15' AND reference_no IN ('0926 025','0925 025') AND stock_reserve_id IS NULL ORDER BY id")->fetchAll();
foreach ($moves as $m) {
    $s = $db->query("SELECT s.batch_number, s.qty_total, s.qty_available, s.qty_reserved, it.ingredient_master_id, im.name master, it.id tech_id
        FROM t_stock s
        LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
        LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
        WHERE s.id={$m['stock_id']}")->fetch();
    printf("mov#%-5s stock=%-5s batch=%-14s qty=%s  | %-28s master_id=%s\n",
        $m['id'], $m['stock_id'], $s['batch_number'], $m['converted_qty'], mb_substr($s['master']??'-',0,26), $s['ingredient_master_id']??'-');
}

echo "\n=== C. qty kebutuhan per ingredient check 76 ===\n";
$needs = $db->query("SELECT f.id, f.ingredient_master_id, f.percentage, im.name master
  FROM t_formula_detail f JOIN m_ingredient_master im ON im.id=f.ingredient_master_id
  WHERE f.formula_id = (SELECT formula_id FROM t_purchase_orders_items WHERE id=? )")->fetchAll();
echo "  (diambil dari formula poItem) -- placeholder\n";

echo "\n=== D. Check header ===\n";
$c = $db->query("SELECT * FROM t_ppic_material_check WHERE id=76")->fetch();
foreach ([['total_produksi','qty_produksi','netto_produk'],['overhead_type','overhead_value'],['po_id','po_item_id','formula_id','status'],[ 'created_by']] as $grp) {
    foreach ($grp as $k) echo "  $k=".($c[$k]??'-')."\n";
}

echo "\n=== E. Detail tbl check 76 (dengan kolom benar) ===\n";
$details = $db->query("SELECT d.*, im.name master FROM t_ppic_material_check_detail d LEFT JOIN m_ingredient_master im ON im.id=d.ingredient_master_id WHERE d.check_id=76 ORDER BY d.id")->fetchAll();
foreach ($details as $d) printf("  d#%-5s master_id=%-4s %-26s percent=%-6s kebutuhan=%-10s stock_reserve_id=%s\n",
    $d['id'], $d['ingredient_master_id'], mb_substr($d['master']??'-',0,24), $d['percentage'], $d['qty_kebutuhan'], $d['stock_reserve_id']??'-');