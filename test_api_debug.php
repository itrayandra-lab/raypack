<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Formula;

echo "=== DEBUG API - CEK RELASI ===\n\n";

// Test formula #30 yang harusnya punya semua data
echo "1. Test Formula #30 dengan with():\n";
$formula = Formula::with([
    'specification.packagingType',
    'productApproval.manufacture',
    'productApproval.creator',
    'productApproval.updater',
    'procedures'
])->find(30);

if ($formula) {
    echo "Formula: {$formula->formula_no}\n";
    echo "Specification: " . ($formula->specification ? "ADA (ID: {$formula->specification->id})" : "NULL") . "\n";
    echo "Product Approval: " . ($formula->productApproval ? "ADA (ID: {$formula->productApproval->id})" : "NULL") . "\n";
    echo "Procedures: " . $formula->procedures->count() . " items\n";
    
    // Convert to array seperti API
    $array = $formula->toArray();
    echo "\nDalam array:\n";
    echo "- specification: " . (isset($array['specification']) && $array['specification'] ? "ADA" : "NULL/KOSONG") . "\n";
    echo "- product_approval: " . (isset($array['product_approval']) && $array['product_approval'] ? "ADA" : "NULL/KOSONG") . "\n";
    echo "- procedures: " . (isset($array['procedures']) ? count($array['procedures']) . " items" : "NULL/KOSONG") . "\n";
}

echo "\n\n2. Test dengan query builder seperti di controller:\n";
$baseRelations = [
    'sampleRequest',
    'customer',
    'sales',
    'formulator',
    'operator',
    'details.ingredientMaster',
    'details.ingredientInciMap',
    'details.supplier',
    'details.ingredientFunction',
    'specification.packagingType',
    'productApproval.manufacture',
    'productApproval.creator',
    'productApproval.updater',
    'procedures'
];

$formulas = Formula::with($baseRelations)->whereIn('id', [30, 33])->get();

foreach ($formulas as $f) {
    echo "\nFormula: {$f->formula_no}\n";
    echo "- Specification: " . ($f->specification ? "ADA" : "NULL") . "\n";
    echo "- Product Approval: " . ($f->productApproval ? "ADA" : "NULL") . "\n";
    echo "- Procedures: " . $f->procedures->count() . " items\n";
    
    $array = $f->toArray();
    echo "Dalam array:\n";
    echo "  - specification: " . (isset($array['specification']) && $array['specification'] ? "ADA" : "NULL") . "\n";
    echo "  - product_approval: " . (isset($array['product_approval']) && $array['product_approval'] ? "ADA" : "NULL") . "\n";
    echo "  - procedures: " . count($array['procedures']) . " items\n";
}

echo "\n\n3. Cek nama relasi di model:\n";
$formula = Formula::find(30);
echo "Relasi yang tersedia:\n";
$reflection = new ReflectionClass($formula);
$methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);
foreach ($methods as $method) {
    if ($method->class === 'App\Models\Formula' && 
        !in_array($method->name, ['__construct', 'boot', 'booted']) &&
        $method->getNumberOfParameters() === 0) {
        $name = $method->name;
        if (in_array($name, ['specification', 'productApproval', 'procedures'])) {
            echo "- {$name}\n";
        }
    }
}

echo "\n=== SELESAI ===\n";
