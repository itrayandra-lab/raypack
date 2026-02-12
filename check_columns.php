<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

$columns = Schema::getColumnListing('m_brand');
echo "Columns in m_brand:\n";
print_r($columns);

$columnsProducts = Schema::getColumnListing('m_products');
echo "\nColumns in m_products:\n";
print_r($columnsProducts);

$tables = DB::select('SHOW TABLES');
echo "\nAll Tables:\n";
print_r($tables);
