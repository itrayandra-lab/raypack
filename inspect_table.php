<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$table = 'm_ingredient_inci_map';
$columns = Schema::getColumnListing($table);
echo "Columns:\n";
print_r($columns);

$indexes = DB::select("SHOW INDEX FROM $table");
echo "Indexes:\n";
print_r($indexes);

// For foreign keys we might need something else for MySQL
$fks = DB::select("
    SELECT 
        COLUMN_NAME, 
        CONSTRAINT_NAME, 
        REFERENCED_TABLE_NAME, 
        REFERENCED_COLUMN_NAME 
    FROM 
        INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE 
        TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = '$table' 
        AND REFERENCED_TABLE_NAME IS NOT NULL
");
echo "Foreign Keys:\n";
print_r($fks);
