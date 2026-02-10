<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Employee;

$employees = Employee::whereHas('division', function ($q) {
    $q->where('code_div', 'MKT');
})->with('company')->get();

foreach ($employees as $employee) {
    echo "ID: " . $employee->id . "\n";
    echo "Name: " . $employee->name . "\n";
    echo "Company: " . ($employee->company ? $employee->company->nama : 'No Company') . "\n";
    echo "-------------------\n";
}
