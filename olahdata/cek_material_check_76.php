<?php
require 'koneksi.php';
$db = koneksi();

$id = 76;

echo "=== t_ppic_material_check id=$id ===\n";
$row = $db->query("SELECT * FROM t_ppic_material_check WHERE id = $id")->fetch();
if (!$row) { echo "TIDAK DITEMUKAN\n"; exit; }
foreach ($row as $k => $v) {
    echo str_pad($k, 30) . ": " . (is_null($v) ? 'NULL' : $v) . "\n";
}

echo "\n=== Detail (t_ppic_material_check_detail) ===\n";
$details = $db->query("SELECT * FROM t_ppic_material_check_detail WHERE check_id = $id ORDER BY id")->fetchAll();
echo "Jumlah detail: " . count($details) . "\n";
foreach ($details as $i => $d) {
    echo "--- Detail #" . ($i+1) . " ---\n";
    foreach ($d as $k => $v) {
        echo "  " . str_pad($k, 30) . ": " . (is_null($v) ? 'NULL' : $v) . "\n";
    }
}