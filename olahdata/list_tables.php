<?php
require 'koneksi.php';
$db = koneksi();
$rows = $db->query('SHOW TABLES')->fetchAll();
foreach ($rows as $r) {
    $v = array_values($r);
    $t = $v[0];
    if (stripos($t, 'purchase') !== false || stripos($t, 'production') !== false ||
        stripos($t, 'formula') !== false || stripos($t, 'uom') !== false ||
        stripos($t, 'product') !== false || stripos($t, 'brand') !== false ||
        stripos($t, 'ingredient') !== false || stripos($t, 'ppic') !== false) {
        echo $t, "\n";
    }
}