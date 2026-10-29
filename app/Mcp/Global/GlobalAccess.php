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
        ];
    }
}
