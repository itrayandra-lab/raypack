<?php
require 'koneksi.php';
$db = koneksi();
$CHECK_ID = 77;

echo "=== CHECK DETAIL MERAH MUDA MAWAR (master id ruang) ===\n";
$rows = $db->query("SHOW COLUMNS FROM t_ppic_material_check_detail")->fetchAll();
foreach ($rows as $r) if (stripos($r['Field'],'ingredient') !== false) echo "  col: ", $r['Field'], "\n";

echo "\n=== FORMULA MERAH MUDA MAWAR master id ===\n";
$rows = $db->query("SELECT fd.ingredient_master_id, fd.percentage, im.name
  FROM t_formula_detail fd
  LEFT JOIN m_ingredient_master im ON im.id=fd.ingredient_master_id
  WHERE fd.formula_id=508 AND (im.name LIKE '%MAWAR%')")->fetchAll();
foreach ($rows as $r) printf("  formula: master_id=%s pct=%s name='%s'\n",
    $r['ingredient_master_id'], $r['percentage'], $r['name']);

echo "\n=== CHECK DETAIL MERAH MUDA MAWAR ===\n";
$rows = $db->query("SELECT d.id, d.ingredient_master_id, d.original_ingredient_master_id, im.name
  FROM t_ppic_material_check_detail d
  LEFT JOIN m_ingredient_master im ON im.id=d.ingredient_master_id
  WHERE d.check_id=$CHECK_ID AND im.name LIKE '%MAWAR%'")->fetchAll();
foreach ($rows as $r) printf("  detail#%s: master_id=%s original=%s name='%s'\n",
    $r['id'], $r['ingredient_master_id'], $r['original_ingredient_master_id']??'-', $r['name']);

echo "\n=== MOVEMENT #3509 & STOCK 282 master id ===\n";
$rows = $db->query("SELECT s.id stock_id, s.item_id, it.ingredient_master_id, it.id it_id, im.name
  FROM t_stock s
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE s.id=282")->fetchAll();
foreach ($rows as $r) printf("  stock 282: item_id=%s it_id=%s master_id=%s name='%s'\n",
    $r['item_id'], $r['it_id'], $r['ingredient_master_id'], $r['name']);

echo "\n=== ALL reserve Consumed utk check 77 beserta master id ===\n";
$rows = $db->query("SELECT r.id, r.stock_id, it.ingredient_master_id, im.name
  FROM t_stock_reserve r
  LEFT JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.ppic_material_check_id=$CHECK_ID AND r.status='Consumed'
  ORDER BY it.ingredient_master_id, r.id")->fetchAll();
foreach ($rows as $r) printf("  reserve#%-5s stock=%-4s master_id=%s name='%s'\n",
    $r['id'], $r['stock_id'], $r['ingredient_master_id']??'-', $r['name']??'-');