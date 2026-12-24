<?php

namespace App\Filament\Concerns;

use App\Enums\AdminPermission;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Closes a resource, with its pages, actions and menu entry, to admins who
 * were not given its section.
 */
trait RequiresAdminPermission
{
    /**
     * Null keeps the resource to super admins.
     */
    abstract protected static function adminPermission(): ?AdminPermission;

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $admin = auth()->user();
        $permission = static::adminPermission();

        $isAllowed = $admin instanceof User
            && ($permission === null ? $admin->isSuperAdmin() : $admin->hasAdminPermission($permission));

        return $isAllowed ? parent::getAuthorizationResponse($action, $record) : Response::deny();
    }
}
