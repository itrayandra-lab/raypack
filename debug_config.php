<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Check Group 17
$group17 = \Illuminate\Support\Facades\DB::table('m_attribute_group')->where('id', 17)->first();
echo "Group 17: " . ($group17 ? $group17->code : 'NOT FOUND') . "\n";

// Check Group 16
$group16 = \Illuminate\Support\Facades\DB::table('m_attribute_group')->where('id', 16)->first();
echo "Group 16: " . ($group16 ? $group16->code : 'NOT FOUND') . "\n";

// Check Statuses
$statuses = \Illuminate\Support\Facades\DB::table('m_attribute')->where('group_id', 17)->pluck('code', 'id');
echo "Statuses in Group 17: " . $statuses->toJson() . "\n";

// Check INTERNAL attribute
$internal = \Illuminate\Support\Facades\DB::table('m_attribute')
    ->join('m_attribute_group', 'm_attribute.group_id', '=', 'm_attribute_group.id')
    ->where('m_attribute_group.code', 'TYP_ORDER')
    ->where('m_attribute.code', 'INTERNAL')
    ->select('m_attribute.id', 'm_attribute.code', 'm_attribute_group.code as group_code')
    ->first();
echo "INTERNAL Attribute: " . ($internal ? "Found ID: {$internal->id}" : "NOT FOUND") . "\n";
