<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Brand;
use App\Models\User;

$user = User::whereHas('employee', function ($q) {
    $q->whereNotNull('company_id');
})->first();

if (!$user) {
    echo "No user with company found.\n";
    exit;
}

$companyId = $user->employee->company_id;
echo "Testing for User: " . $user->name . " (Company ID: $companyId)\n";

$allBrands = Brand::count();
echo "Total Brands in DB: $allBrands\n";

$filteredBrands = Brand::whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
    $q->where('company_id', $companyId);
})->count();
echo "Filtered Brands for Company $companyId: $filteredBrands\n";

$brands = Brand::whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
    $q->where('company_id', $companyId);
})->with('customer')->limit(5)->get();

foreach ($brands as $brand) {
    echo "- Brand: " . $brand->brand_name . " (Customer: " . ($brand->customer->nama_customer ?? 'N/A') . ")\n";
}
