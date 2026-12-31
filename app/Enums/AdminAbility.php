<?php

namespace App\Enums;

/**
 * What an admin may do inside a section of the panel. Every other ability
 * needs View as well.
 */
enum AdminAbility: string
{
    case View = 'view';
    case Create = 'create';
    case Edit = 'edit';
    case Delete = 'delete';
    case Approve = 'approve';
    case ViewSensitive = 'view_sensitive';

    public function label(): string
    {
        return __("enums.admin_ability.{$this->value}");
    }
}
