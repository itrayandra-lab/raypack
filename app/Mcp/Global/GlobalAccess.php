<?php

namespace App\Mcp\Global;

use App\Mcp\Erp\ErpPermissionChecker;
use App\Models\User;

class GlobalAccess
{
    public function __construct(
        private readonly ErpPermissionChecker $permissions,
    ) {
        //
    }

    public function formulaSpecifications(User $user): bool
    {
        return $this->permissions->allows($user, 'view formula specifications');
    }

    public function procedures(User $user): bool
    {
        return $this->permissions->allows($user, 'view procedures');
    }

    public function formulationVerification(User $user): bool
    {
        return $this->permissions->allows($user, 'view formulation verification');
    }

    public function expiredProducts(User $user): bool
    {
        return $this->permissions->allows($user, 'view rnd expired products');
    }

    public function stability(User $user): bool
    {
        return $this->permissions->allows($user, 'view stability');
    }

    public function pendingFormulaRequests(User $user): bool
    {
        return $this->permissions->allows($user, 'view pending requests');
    }

    public function sampleRequestMode(User $user): ?string
    {
        if ($this->permissions->allows($user, 'monitoring all sample requests')) {
            return 'monitoring';
        }

        if ($this->permissions->allows($user, 'view rnd sample requests')) {
            return 'rnd';
        }

        if ($this->permissions->allows($user, 'view marketing sample requests')) {
            return 'marketing';
        }

        return null;
    }

    public function sampleRequests(User $user): bool
    {
        return $this->sampleRequestMode($user) !== null;
    }

    public function sampleRequestTracking(User $user): bool
    {
        return $this->permissions->allows($user, 'view sample request tracking');
    }

    public function productApprovals(User $user): bool
    {
        return $this->permissions->allows($user, 'view product approvals');
    }

    public function deliveryMonitoring(User $user): bool
    {
        return $this->permissions->allows($user, 'view delivery monitoring');
    }

    public function companies(User $user): bool
    {
        return $this->permissions->allows($user, 'view companies');
    }

    public function divisions(User $user): bool
    {
        return $this->permissions->allows($user, 'view divisions');
    }

    public function employees(User $user): bool
    {
        return $this->permissions->allows($user, 'view employees');
    }

    public function users(User $user): bool
    {
        return $this->permissions->allows($user, 'view users');
    }

    public function suppliers(User $user): bool
    {
        return $this->permissions->allows($user, 'view suppliers');
    }

    public function ingredientMasters(User $user): bool
    {
        return $this->permissions->allows($user, 'view ingredient master');
    }

    public function ingredientFunctions(User $user): bool
    {
        return $this->permissions->allows($user, 'view ingredient functions');
    }

    public function ingredientsTechnical(User $user): bool
    {
        return $this->permissions->allows($user, 'view ingredients technical');
    }

    public function ingredientInciMaps(User $user): bool
    {
        // INCI map is part of the ingredient master detail page.
        return $this->permissions->allows($user, 'view ingredient master');
    }

    public function products(User $user): bool
    {
        return $this->permissions->allows($user, 'view products');
    }

    public function productCategories(User $user): bool
    {
        return $this->permissions->allows($user, 'view product categories');
    }

    public function customers(User $user): bool
    {
        return $this->permissions->allows($user, 'view customers');
    }

    public function customerContacts(User $user): bool
    {
        return $this->permissions->allows($user, 'view customer contacts');
    }

    public function brands(User $user): bool
    {
        return $this->permissions->allows($user, 'view brands');
    }

    public function attributes(User $user): bool
    {
        return $this->permissions->allows($user, 'view attributes');
    }

    public function materials(User $user): bool
    {
        return $this->permissions->allows($user, 'view materials');
    }

    public function ppicMaterialChecks(User $user): bool
    {
        return $this->permissions->allows($user, 'ppic.material-check.view');
    }

    public function ppicPackagingChecks(User $user): bool
    {
        return $this->permissions->allows($user, 'ppic.packaging-check.view');
    }

    public function packagingTypes(User $user): bool
    {
        return $this->permissions->allows($user, 'view packaging types');
    }

    public function uoms(User $user): bool
    {
        return $this->permissions->allows($user, 'view uoms');
    }

    public function banks(User $user): bool
    {
        return $this->permissions->allows($user, 'view banks');
    }

    public function warehouses(User $user): bool
    {
        return $this->permissions->allows($user, 'view warehouses');
    }

    public function resourceMachines(User $user): bool
    {
        return $this->permissions->allows($user, 'view resource machines');
    }

    public function purchaseRequests(User $user): bool
    {
        return $this->permissions->allows($user, 'view purchase requests');
    }

    public function procurementOrders(User $user): bool
    {
        return $this->permissions->allows($user, 'view procurement orders');
    }

    public function purchaseOrders(User $user): bool
    {
        return $this->permissions->allows($user, 'view purchase orders in');
    }

    public function cashFlows(User $user): bool
    {
        return $this->permissions->allows($user, 'view cash flows');
    }

    public function converters(User $user): bool
    {
        return $this->permissions->allows($user, 'view converters');
    }

    public function rawPrices(User $user): bool
    {
        return $this->permissions->allows($user, 'view raw prices');
    }

    public function hppCalculations(User $user): bool
    {
        return $this->permissions->allowsAny($user, ['view hpp calculations', 'create hpp calculations']);
    }

    public function quotations(User $user): bool
    {
        return $this->permissions->allowsAny($user, [
            'view quotations',
            'create quotations',
            'edit quotations',
            'approve quotations',
        ]);
    }

    public function costingParameters(User $user): bool
    {
        return $this->permissions->allows($user, 'manage costing parameters');
    }

    public function goodsReceipts(User $user): bool
    {
        return $this->permissions->allows($user, 'view penerimaan barang');
    }

    public function stocks(User $user): bool
    {
        return $this->permissions->allows($user, 'view stock');
    }

    public function rawMaterialStocks(User $user): bool
    {
        return $this->permissions->allows($user, 'wh-ing.stock.view');
    }

    public function rawMaterialPurchases(User $user): bool
    {
        return $this->permissions->allows($user, 'wh-ing.purchase.view');
    }

    public function rawMaterialIssues(User $user): bool
    {
        return $this->permissions->allows($user, 'wh-ing.stock.release');
    }

    public function packagingStocks(User $user): bool
    {
        return $this->permissions->allows($user, 'wh-bk.stock.view');
    }

    public function packagingPurchases(User $user): bool
    {
        return $this->permissions->allows($user, 'wh-bk.purchase.view');
    }

    public function packagingIssues(User $user): bool
    {
        return $this->permissions->allows($user, 'wh-bk.stock.release');
    }

    public function deliveryNotes(User $user): bool
    {
        return $this->permissions->allows($user, 'view delivery notes');
    }

    public function produksi(User $user): bool
    {
        return $this->permissions->allows($user, 'view produksi');
    }

    public function hki(User $user): bool
    {
        return $this->permissions->allows($user, 'view hki');
    }

    public function trackingNotifications(User $user): bool
    {
        return $this->permissions->allows($user, 'view tracking notifications');
    }

    public function bpom(User $user): bool
    {
        return $this->permissions->allows($user, 'view bpom');
    }

    public function guidance(User $user): bool
    {
        return $this->permissions->allows($user, 'view guidance');
    }

    public function sampleFeedback(User $user): bool
    {
        return $this->permissions->allows($user, 'view sample feedback');
    }

    public function notifications(User $user): bool
    {
        return $this->permissions->allows($user, 'view notifications');
    }

    public function purchaseOrderPrices(User $user): bool
    {
        return $this->permissions->allows($user, 'view purchase order prices');
    }

    public function purchaseOrderInvoicePrices(User $user): bool
    {
        return $this->permissions->allows($user, 'view purchase order price invoice');
    }

    /**
     * @return array<string, bool|string|null>
     */
    public function summary(User $user): array
    {
        return [
            'formula_specifications' => $this->formulaSpecifications($user),
            'procedures' => $this->procedures($user),
            'formulation_verification' => $this->formulationVerification($user),
            'expired_products' => $this->expiredProducts($user),
            'stability' => $this->stability($user),
            'pending_formula_requests' => $this->pendingFormulaRequests($user),
            'sample_requests' => $this->sampleRequestMode($user),
            'sample_deliveries' => $this->deliveryNotes($user) || $this->deliveryMonitoring($user),
            'companies' => $this->companies($user),
            'divisions' => $this->divisions($user),
            'employees' => $this->employees($user),
            'users' => $this->users($user),
            'suppliers' => $this->suppliers($user),
            'ingredient_master' => $this->ingredientMasters($user),
            'ingredient_functions' => $this->ingredientFunctions($user),
            'ingredients_technical' => $this->ingredientsTechnical($user),
            'ingredient_inci_maps' => $this->ingredientInciMaps($user),
            'products' => $this->products($user),
            'product_categories' => $this->productCategories($user),
            'customers' => $this->customers($user),
            'customer_contacts' => $this->customerContacts($user),
            'brands' => $this->brands($user),
            'purchase_order_prices' => $this->purchaseOrderPrices($user),
            'purchase_order_invoice_prices' => $this->purchaseOrderInvoicePrices($user),
            'attributes' => $this->attributes($user),
            'materials' => $this->materials($user),
            'ppic_material_checks' => $this->ppicMaterialChecks($user),
            'ppic_packaging_checks' => $this->ppicPackagingChecks($user),
            'packaging_types' => $this->packagingTypes($user),
            'uoms' => $this->uoms($user),
            'banks' => $this->banks($user),
            'warehouses' => $this->warehouses($user),
            'resource_machines' => $this->resourceMachines($user),
            'purchase_requests' => $this->purchaseRequests($user),
            'procurement_orders' => $this->procurementOrders($user),
            'purchase_orders' => $this->purchaseOrders($user),
            'cash_flows' => $this->cashFlows($user),
            'converters' => $this->converters($user),
            'raw_prices' => $this->rawPrices($user),
            'hpp_calculations' => $this->hppCalculations($user),
            'quotations' => $this->quotations($user),
            'costing_parameters' => $this->costingParameters($user),
            'goods_receipts' => $this->goodsReceipts($user),
            'stocks' => $this->stocks($user),
            'raw_material_stocks' => $this->rawMaterialStocks($user),
            'raw_material_purchases' => $this->rawMaterialPurchases($user),
            'raw_material_issues' => $this->rawMaterialIssues($user),
            'packaging_stocks' => $this->packagingStocks($user),
            'packaging_purchases' => $this->packagingPurchases($user),
            'packaging_issues' => $this->packagingIssues($user),
            'delivery_notes' => $this->deliveryNotes($user),
            'produksi' => $this->produksi($user),
            'hki' => $this->hki($user),
            'tracking_notifications' => $this->trackingNotifications($user),
            'bpom' => $this->bpom($user),
            'guidance' => $this->guidance($user),
            'sample_feedback' => $this->sampleFeedback($user),
            'notifications' => $this->notifications($user),
        ];
    }
}
