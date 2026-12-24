<?php

namespace App\Enums;

/**
 * The sections of the admin panel an admin can be let into. Super admins have
 * all of them, and only they manage other admins and read the activity log.
 */
enum AdminPermission: string
{
    case Suppliers = 'suppliers';
    case Users = 'users';
    case Rfqs = 'rfqs';
    case Products = 'products';
    case Billing = 'billing';
    case Catalogue = 'catalogue';
    case Content = 'content';
    case Tenders = 'tenders';
    case Moderation = 'moderation';
    case Reports = 'reports';

    public function label(): string
    {
        return __("enums.admin_permission.{$this->value}");
    }
}
