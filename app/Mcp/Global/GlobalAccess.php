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
        ];
    }
}
