<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            AdminAccessSeeder::class,
            FormulaStatusPermissionsSeeder::class,
            FormulaSpecificationPermissionsSeeder::class,
            CompanySeeder::class,
            DivisionSeeder::class,
            EmployeeSeeder::class,
            CustomerSeeder::class,
            CustomerContactSeeder::class,
            BrandSeeder::class,
            ProductCategorySeeder::class,
            IngredientFunctionSeeder::class,
            SupplierSeeder::class,
            WarehouseSeeder::class,
            ResourceMachineSeeder::class,
            IngredientsTechnicalSeeder::class,
            MaterialSeeder::class,
            UomSeeder::class,
            PackagingTypeSeeder::class,
            IngredientMasterSeeder::class,
            IngredientInciMapSeeder::class,
            SampleRequestSeeder::class,
            SuperAdminSeeder::class,
            ProductApprovalSignoffPermissionsSeeder::class,
        ]);
    }
}
