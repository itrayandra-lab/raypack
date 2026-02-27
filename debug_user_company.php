<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = \App\Models\User::where('email', 'aprijalmuhamad53@gmail.com')->first();

if (!$user) {
    echo "User tidak ditemukan\n";
    exit;
}

echo "=== USER INFO ===\n";
echo "ID: {$user->id}\n";
echo "Name: {$user->name}\n";
echo "Email: {$user->email}\n";
echo "\n";

echo "=== ROLES ===\n";
$roles = $user->roles->pluck('name')->toArray();
echo implode(', ', $roles) . "\n";
echo "\n";

$isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
echo "Is Excluded Role (Super Admin/IT Raycorp): " . ($isExcludedRole ? 'YES' : 'NO') . "\n";
echo "\n";

echo "=== EMPLOYEE INFO ===\n";
if ($user->employee) {
    echo "Employee ID: {$user->employee->id}\n";
    echo "Employee Name: {$user->employee->name}\n";
    if ($user->employee->company) {
        echo "Company from Employee: {$user->employee->company->nama} (ID: {$user->employee->company->id})\n";
    } else {
        echo "No company in employee\n";
    }
} else {
    echo "No employee data\n";
}
echo "\n";

echo "=== ACCESS COMPANY ===\n";
$accessCompanies = $user->companies()->get();
echo "Total Access Companies: {$accessCompanies->count()}\n";
foreach ($accessCompanies as $company) {
    $isPrimary = $company->pivot->is_primary ? 'PRIMARY' : '';
    echo "- {$company->nama} (ID: {$company->id}) {$isPrimary}\n";
}
echo "\n";

echo "=== ALL COMPANIES (for Super Admin) ===\n";
$allCompanies = \App\Models\Company::all();
echo "Total Companies in System: {$allCompanies->count()}\n";
foreach ($allCompanies as $company) {
    echo "- {$company->nama} (ID: {$company->id})\n";
}
echo "\n";

echo "=== LOGIC TEST ===\n";
if ($isExcludedRole) {
    $userCompanies = \App\Models\Company::all();
    echo "Using ALL companies (Super Admin mode)\n";
} else {
    $userCompanies = $user->companies()->get();
    echo "Using access_company table\n";
    
    if ($userCompanies->isEmpty() && $user->employee && $user->employee->company) {
        $userCompanies = collect([$user->employee->company]);
        echo "Fallback to employee company\n";
    }
}

echo "Final userCompanies count: {$userCompanies->count()}\n";
echo "Companies in dropdown:\n";
foreach ($userCompanies as $company) {
    echo "- {$company->nama} (ID: {$company->id})\n";
}
$hasMultipleCompanies = $isExcludedRole || $userCompanies->count() > 1;
echo "Has Multiple Companies: " . ($hasMultipleCompanies ? 'YES' : 'NO') . "\n";
echo "Should show dropdown: " . ($userCompanies->isNotEmpty() && $hasMultipleCompanies ? 'YES' : 'NO') . "\n";

echo "\n=== CHECK DROPDOWN RENDERING ===\n";
echo "Active Company ID from session: " . (session('active_company_id') ?? 'NULL') . "\n";
