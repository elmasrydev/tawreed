<?php

namespace App\Filament\Concerns;

use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Closes a resource, with its pages, actions and menu entry, to admins whose
 * role does not cover it. The usual view, create, edit and delete actions are
 * checked automatically; a custom action must call `authorize()` with allows().
 */
trait RequiresAdminPermission
{
    /**
     * Null keeps the resource to super admins.
     */
    abstract protected static function adminPermission(): ?AdminPermission;

    /**
     * Whether the signed-in admin may do this in the resource's section.
     */
    public static function allows(AdminAbility $ability): bool
    {
        $admin = auth()->user();
        $permission = static::adminPermission();

        return $admin instanceof User
            && ($permission === null ? $admin->isSuperAdmin() : $admin->hasAdminPermission($permission, $ability));
    }

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $ability = match ($action instanceof UnitEnum ? $action->name : $action) {
            'viewAny', 'view' => AdminAbility::View,
            'create', 'replicate' => AdminAbility::Create,
            'update', 'reorder', 'restore', 'restoreAny' => AdminAbility::Edit,
            'delete', 'deleteAny', 'forceDelete', 'forceDeleteAny' => AdminAbility::Delete,
            default => null,
        };

        return $ability !== null && static::allows($ability)
            ? parent::getAuthorizationResponse($action, $record)
            : Response::deny();
    }
}
