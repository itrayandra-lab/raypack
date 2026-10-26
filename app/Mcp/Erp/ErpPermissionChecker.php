<?php

namespace App\Mcp\Erp;

use App\Models\User;

class ErpPermissionChecker
{
    public const GUARD = 'web';

    public function allows(User $user, string $permission): bool
    {
        return $user->hasRole(['Super Admin', 'IT Raycorp'])
            || $user->checkPermissionTo($permission, self::GUARD);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function allowsAny(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->allows($user, $permission)) {
                return true;
            }
        }

        return false;
    }
}
