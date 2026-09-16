<?php
require 'koneksi.php';
$db = koneksi();
echo "=== t_production ===\n";
foreach ($db->query('SHOW COLUMNS FROM t_production') as $r) echo $r['Field'], '  ', $r['Type'], "\n";
echo "\n=== t_production_items ===\n";
foreach ($db->query('SHOW COLUMNS FROM t_production_items') as $r) echo $r['Field'], '  ', $r['Type'], "\n";
echo "\n=== t_production_po_items ===\n";
foreach ($db->query('SHOW COLUMNS FROM t_production_po_items') as $r) echo $r['Field'], '  ', $r['Type'], "\n";
echo "\n=== t_ppic_material_check_detail ===\n";
foreach ($db->query('SHOW COLUMNS FROM t_ppic_material_check_detail') as $r) echo $r['Field'], '  ', $r['Type'], "\n";
echo "\n=== t_stock_reserve ===\n";
foreach ($db->query('SHOW COLUMNS FROM t_stock_reserve') as $r) echo $r['Field'], '  ', $r['Type'], "\n";
echo "\n=== t_stock ===\n";
foreach ($db->query('SHOW COLUMNS FROM t_stock') as $r) echo $r['Field'], '  ', $r['Type'], "\n";
echo "\n=== t_stock_movement ===\n";
foreach ($db->query('SHOW COLUMNS FROM t_stock_movement') as $r) echo $r['Field'], '  ', $r['Type'], "\n";