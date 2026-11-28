<?php

namespace App\Mcp\Global;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class GlobalCompanyScope
{
    public function applySampleRequests(Builder $query, User $user, bool $includeRnd = false): Builder
    {
        if ($user->hasRole(['Super Admin', 'IT Raycorp'])) {
            return $query;
        }

        $companyCodes = $user->companies()
            ->pluck('code')
            ->filter()
            ->unique()
            ->values();

        if ($companyCodes->isEmpty()) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($companyCodes, $includeRnd): void {
            $query->orWhereIn('t_sample_request.company_id', \App\Models\Company::whereIn('code', $companyCodes)->select('id'));

            if ($includeRnd) {
                $query->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
            }
        });
    }
}
