<?php
require 'koneksi.php';
$db = koneksi();

$stockId = 202;

$stmt = $db->query("SELECT * FROM t_stock_movement WHERE stock_id = $stockId ORDER BY transaction_date ASC, id ASC");
$movements = $stmt->fetchAll();

$balance = 0.0;
$rows = [];
foreach ($movements as $m) {
    $type = $m['movement_type'];
    if (in_array($type, ['Masuk', 'Stok Awal'])) $balance += (float)$m['converted_qty'];
    else $balance -= (float)$m['converted_qty'];
    $rows[] = [
        'id' => $m['id'],
        'tgl' => $m['transaction_date'],
        'type' => $type,
        'conv' => (float)$m['converted_qty'],
        'balance' => round($balance, 2),
        'ref' => $m['reference_no'],
        'prod' => $m['referensi_product'],
        'reserve_id' => $m['stock_reserve_id'],
        'notes' => $m['notes'],
        'created_by' => $m['created_by'],
    ];
}

echo "=== RUNNING BALANCE (dari bawah ke atas seperti web) ===\n";
foreach (array_reverse($rows) as $r) {
    $sign = in_array($r['type'], ['Masuk', 'Stok Awal']) ? '+' : '-';
    printf("%s | %-8s | %s%'.2s | sisa=%8.2f | ref=%s | res=%s | by=%s\n",
        $r['tgl'], $r['type'], $sign, $r['conv'], $r['balance'], $r['ref'], $r['reserve_id'], $r['created_by']);
}

echo "\n=== Total ===\n";
$masuk = 0; $keluar = 0;
foreach ($rows as $r) {
    if (in_array($r['type'], ['Masuk','Stok Awal'])) $masuk += $r['conv'];
    else $keluar += $r['conv'];
}
printf("Total Masuk : %.3f\nTotal Keluar: %.3f\nSelisih     : %.3f\n", $masuk, $keluar, $masuk - $keluar);

echo "\n=== t_stock id 202 (kondisi terakhir) ===\n";
$s = $db->query("SELECT qty_total, qty_available, qty_reserved, last_updated FROM t_stock WHERE id = $stockId")->fetch();
print_r($s);