<?php

namespace App\Mcp\Global;

use App\Mcp\Erp\ErpPermissionChecker;
use App\Models\Formula;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class FormulaListQuery
{
    public const STATUSES = ['draft', 'checking', 'release', 'update'];

    public function __construct(
        private readonly ErpPermissionChecker $permissions,
    ) {
        //
    }

    public function can(User $user, string $permission): bool
    {
        return $this->permissions->allows($user, $permission);
    }

    public function accessMode(User $user): ?string
    {
        if ($this->can($user, 'view formulas')) {
            return 'formula';
        }

        if ($this->can($user, 'monitoring formulas')) {
            return 'monitoring';
        }

        return null;
    }

    public function allowedStatuses(User $user): array
    {
        $allowedStatuses = [];

        if ($this->can($user, 'view formulas draft')) {
            $allowedStatuses[] = 'draft';
        }

        if ($this->can($user, 'view formulas checking')) {
            $allowedStatuses[] = 'checking';
        }

        if ($this->can($user, 'view formulas release')) {
            $allowedStatuses[] = 'release';
        }

        if ($this->can($user, 'view formulas all status')) {
            $allowedStatuses = self::STATUSES;
        }

        if ($allowedStatuses === [] && $this->can($user, 'monitoring formulas')) {
            return self::STATUSES;
        }

        return $allowedStatuses;
    }

    public function baseQuery(User $user): Builder
    {
        return Formula::with([
            'sampleRequest.brand', 'customer', 'formulator', 'operator', 'creator',
        ])
            ->whereIn('status', $this->allowedStatuses($user))
            ->orderBy('created_at', 'desc');
    }

    public function applyFilters(Builder $query, ?string $statusFilter = null, ?string $search = null, ?int $formulatorId = null): Builder
    {
        if ($statusFilter !== null && $statusFilter !== '' && $statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($formulatorId !== null) {
            $query->where('formulator_id', $formulatorId);
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('formula_no', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('nama_customer', 'like', "%{$search}%");
                    });

                if (stripos($search, 'inovasi') !== false || stripos($search, 'innovation') !== false) {
                    $query->orWhere('is_innovation', true);
                }
            });
        }

        return $query;
    }

    public function paginate(
        User $user,
        ?string $statusFilter = null,
        ?string $search = null,
        int $page = 1,
        int $perPage = 10,
        ?int $formulatorId = null
    ): LengthAwarePaginator {
        return $this->applyFilters($this->baseQuery($user), $statusFilter, $search, $formulatorId)
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function counts(User $user): array
    {
        $allowedStatuses = $this->allowedStatuses($user);

        $statusCounts = [
            'draft' => in_array('draft', $allowedStatuses, true) ? Formula::where('status', 'draft')->count() : 0,
            'checking' => in_array('checking', $allowedStatuses, true) ? Formula::where('status', 'checking')->count() : 0,
            'release' => in_array('release', $allowedStatuses, true) ? Formula::where('status', 'release')->count() : 0,
            'update' => in_array('update', $allowedStatuses, true) ? Formula::where('status', 'update')->count() : 0,
        ];

        return [
            'counts' => $statusCounts,
            'total' => Formula::whereIn('status', $allowedStatuses)->count(),
            'allowed_statuses' => $allowedStatuses,
        ];
    }
}
