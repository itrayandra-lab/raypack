<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$attributes = \Illuminate\Support\Facades\DB::table('m_attribute')
    ->join('m_attribute_group', 'm_attribute.group_id', '=', 'm_attribute_group.id')
    ->whereIn('m_attribute_group.code', ['STS_ORDER', 'STS_REQUEST'])
    ->select('m_attribute.id', 'm_attribute.code', 'm_attribute.name', 'm_attribute_group.code as group_code')
    ->get();

foreach ($attributes as $attr) {
    echo "{$attr->id} | {$attr->group_code} | {$attr->code} | {$attr->name}\n";
}
