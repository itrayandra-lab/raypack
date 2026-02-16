<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// 1. Check Attributes for INTERNAL type
$internalType = \Illuminate\Support\Facades\DB::table('m_attribute')
    ->join('m_attribute_group', 'm_attribute.group_id', '=', 'm_attribute_group.id')
    ->where('m_attribute_group.code', 'TYP_ORDER')
    ->where('m_attribute.code', 'INTERNAL')
    ->select('m_attribute.id', 'm_attribute.code')
    ->first();

echo "INTERNAL Type ID: " . ($internalType ? $internalType->id : 'NOT FOUND') . "\n";

// 2. Check some POs
$pos = \Illuminate\Support\Facades\DB::table('t_purchase_orders')
    ->limit(5)
    ->get();

echo "Total POs: " . $pos->count() . "\n";
foreach ($pos as $po) {
    echo "ID: $po->id | TypeID: $po->po_type_id | Source: $po->po_source | Status: $po->status | Number: $po->po_number\n";
}

// 3. Check Current User (if we can simulate one, otherwise just dump what we know about company filtering)
// Hard to simulate Auth::user() in script easily without login, so we'll skip user check for now 
// and deduce from PO data vs what the controller expects.
