<?php

namespace App\Mcp\Global;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Mcp\Request;

/**
 * Shared lookup helpers for master data tools.
 *
 * Lookups are index-friendly on purpose:
 * - `id` uses the primary key.
 * - `name` uses an exact match.
 * - `q` uses a trailing-wildcard prefix match (`value%`), never `%value%`.
 */
class MasterDataQuery
{
    public function applyLookup(Builder $query, Request $request, string $nameColumn, ?string $codeColumn = null): void
    {
        $id = $request->get('id');

        if (is_numeric($id)) {
            $query->where($query->qualifyColumn('id'), (int) $id);
        }

        $name = $this->text($request->get('name'));

        if ($name !== null) {
            $query->where($nameColumn, $name);
        }

        $prefix = $this->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->where(function (Builder $query) use ($prefix, $nameColumn, $codeColumn): void {
                $query->where($nameColumn, 'like', $prefix);

                if ($codeColumn !== null) {
                    $query->orWhere($codeColumn, 'like', $prefix);
                }
            });
        }
    }

    public function equal(Builder $query, Request $request, string $parameter, string $column): void
    {
        $value = $request->get($parameter);

        if ($value === null || $value === '') {
            return;
        }

        $query->where($column, $value);
    }

    public function boolean(Builder $query, Request $request, string $parameter, string $column): void
    {
        $value = $request->get($parameter);

        if ($value === null || $value === '') {
            return;
        }

        $query->where($column, filter_var($value, FILTER_VALIDATE_BOOLEAN));
    }

    public function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * Restrict CRM queries to the companies the user can access, mirroring the
     * portal behaviour. Super Admin and IT Raycorp are not restricted.
     */
    public function applyCompanyAccess(Builder $query, User $user, string $relation): void
    {
        if ($user->hasRole(['Super Admin', 'IT Raycorp'])) {
            return;
        }

        $companyIds = $user->companies()->pluck('m_company.id')->all();

        if ($companyIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereHas(
            $relation,
            fn (Builder $related) => $related->whereIn($related->qualifyColumn('company_id'), $companyIds)
        );
    }

    public function prefix(mixed $value): ?string
    {
        $value = $this->text($value);

        if ($value === null) {
            return null;
        }

        // Strip wildcards so the database can use the index for a prefix match.
        $value = str_replace(['%', '_'], '', $value);

        return $value === '' ? null : $value.'%';
    }
}
