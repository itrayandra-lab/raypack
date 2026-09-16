<?php
require 'koneksi.php';
$db = koneksi();
foreach (['t_ppic_material_check_detail', 't_stock_reserve', 't_stock_movement'] as $t) {
    echo "=== $t ===\n";
    foreach ($db->query("SHOW COLUMNS FROM $t") as $c) {
        echo $c['Field'] . ' ' . $c['Type'] . ($c['Null'] === 'NO' ? ' NOT NULL' : '') . "\n";
    }
    echo "\n";
}