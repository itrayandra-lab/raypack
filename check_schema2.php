<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Check required columns in t_purchase_orders
$cols = \DB::select("SHOW COLUMNS FROM t_purchase_orders");
echo "t_purchase_orders columns:\n";
foreach ($cols as $col) {
    $arr = (array)$col;
    echo "  {$arr['Field']}: {$arr['Type']}, Null={$arr['Null']}, Default=" . ($arr['Default'] ?? 'NULL') . "\n";
}

// Check if there's a customer we can use
$customer = \DB::table('m_customer')->first();
echo "\nFirst customer: " . ($customer ? "ID={$customer->id}" : "none") . "\n";

// Check if there's a user we can use
$user = \DB::table('users')->first();
echo "First user: " . ($user ? "ID={$user->id}" : "none") . "\n";
