<?php
require 'koneksi.php';
$db = koneksi();

echo "=== Movement manual (full detail) ===\n";
$ms = $db->query("SELECT id, stock_id, movement_type, qty_change, original_uom_id, converted_uom_id, original_qty, converted_qty, reference_no, product_id, created_by FROM t_stock_movement WHERE id IN (4435,4436,4437,4438,4439,4440,4441) ORDER BY id")->fetchAll();
foreach ($ms as $m) printf("#%-5s stock=%s uom_orig=%s uom_conv=%s qty_change=%s conv_qty=%s ref='%s' product_id=%s created_by=%s\n",
    $m['id'], $m['stock_id'], $m['original_uom_id'], $m['converted_uom_id'], $m['qty_change'], $m['converted_qty'], $m['reference_no'], $m['product_id']??'-', $m['created_by']);

echo "\n=== Total produksi produksi (untuk split ratio) ===\n";
$c = $db->query("SELECT id,(SELECT total_production FROM t_production p JOIN t_production_po_items ppi ON ppi.production_id=p.id WHERE ppi.check_id=76) AS prod_total, total_produksi FROM t_ppic_material_check WHERE id=76")->fetch();
printf("  check76 total_produksi=%s, production total=%s ratio=%.4f\n", $c['total_produksi'], $c['prod_total'], $c['total_produksi']/$c['prod_total']);

echo "\n=== Kebutuhan per ingredient (formula dari detail check) ===\n";
$details = $db->query("SELECT d.*, im.name master FROM t_ppic_material_check_detail d LEFT JOIN m_ingredient_master im ON im.id=d.ingredient_master_id WHERE d.check_id=76 AND d.stock_reserve_id IS NULL ORDER BY d.id")->fetchAll();
foreach ($details as $d) printf("  d#%-5s master=%-4s %-28s qty=%s\n", $d['id'], $d['ingredient_master_id'], mb_substr($d['master'],0,26), $d['qty_kebutuhan']);

echo "\n=== Kebutuhan ingredient NON-NULL (pola yang sudah ada) ===\n";
$d2 = $db->query("SELECT d.id, d.ingredient_master_id, d.stock_reserve_id, d.qty_kebutuhan FROM t_ppic_material_check_detail d WHERE d.check_id=76 AND d.stock_reserve_id IS NOT NULL ORDER BY d.id")->fetchAll();
foreach ($d2 as $d) printf("  d#%-5s master=%-4s reserve=%-5s qty=%s\n", $d['id'], $d['ingredient_master_id'], $d['stock_reserve_id'], $d['qty_kebutuhan']);