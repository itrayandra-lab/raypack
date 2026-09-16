<?php
require 'koneksi.php';
$db = koneksi();
foreach ($db->query('SHOW COLUMNS FROM t_ppic_material_check') as $r) {
    echo $r['Field'], '  ', $r['Type'], "\n";
}