<?php

namespace App\Mcp\Rnd;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class RndCompanyScope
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
            foreach ($companyCodes as $code) {
                $query->orWhereRaw('LEFT(no_request, 3) = ?', [$code]);
            }

            if ($includeRnd) {
                $query->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
            }
        });
    }
}
