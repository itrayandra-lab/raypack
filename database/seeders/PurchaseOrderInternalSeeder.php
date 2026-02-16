<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PurchaseOrder;
use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;
use App\Models\Customer;
use App\Models\Supplier;
use Carbon\Carbon;

class PurchaseOrderInternalSeeder extends Seeder
{
    public function run()
    {
        // Get Attributes
        $typeInternal = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'TYP_ORDER'); })->where('code', 'INTERNAL')->first();
        $statusDraft = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER'); })->where('code', 'DRAFT_SO')->first();
        $statusConfirmed = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER'); })->where('code', 'CONFIRMED_SO')->first();

        $customer = Customer::first();
        $supplier = Supplier::first();
        $currencyIdx = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY'); })->where('code', 'IDR')->first();
        $category = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'SLS_CATEGORY'); })->first();

        if (!$typeInternal || !$statusDraft || !$customer || !$supplier) {
            $this->command->error('Missing required master data (Attributes, Customer, or Supplier).');
            return;
        }

        // Create Draft PO
        PurchaseOrder::create([
            'po_number' => '001/PO-INT/TEST/' . date('m') . '/' . date('Y'),
            'order_number' => '001',
            'po_date' => Carbon::now(),
            'po_type_id' => $typeInternal->id,
            'customer_id' => $customer->id,
            'po_source' => 1, // Assumptions: Source 1
            'brand_id' => null,
            'supplier_id' => $supplier->id,
            'po_category' => $category ? $category->id : null,
            'status' => $statusDraft->id,
            'subtotal' => 1000000,
            'tax_status' => true,
            'tax' => 110000,
            'grand_total' => 1110000,
            'created_by' => 1,
            'currency_id' => $currencyIdx ? $currencyIdx->id : null
        ]);

        // Create Confirmed PO
        if ($statusConfirmed) {
            PurchaseOrder::create([
                'po_number' => '002/PO-INT/TEST/' . date('m') . '/' . date('Y'),
                'order_number' => '002',
                'po_date' => Carbon::now(),
                'po_type_id' => $typeInternal->id,
                'customer_id' => $customer->id,
                'po_source' => 1,
                'brand_id' => null,
                'supplier_id' => $supplier->id,
                'po_category' => $category ? $category->id : null,
                'status' => $statusConfirmed->id,
                'subtotal' => 2000000,
                'tax_status' => true,
                'tax' => 220000,
                'grand_total' => 2220000,
                'created_by' => 1,
                'currency_id' => $currencyIdx ? $currencyIdx->id : null
            ]);
        }
    }
}
