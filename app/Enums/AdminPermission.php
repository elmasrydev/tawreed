<?php

namespace App\Enums;

/**
 * The sections of the admin panel a role can open. Super admins have all of
 * them, and only they manage admins and roles and read the activity log.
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

    /**
     * The abilities that mean something in this section, offered when a role
     * is configured.
     *
     * @return list<AdminAbility>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Suppliers => [AdminAbility::View, AdminAbility::Edit, AdminAbility::Delete, AdminAbility::Approve, AdminAbility::ViewSensitive],
            self::Users => [AdminAbility::View, AdminAbility::Create, AdminAbility::Edit],
            self::Rfqs => [AdminAbility::View, AdminAbility::Delete],
            self::Products, self::Moderation => [AdminAbility::View, AdminAbility::Approve],
            self::Billing => [AdminAbility::View, AdminAbility::Create, AdminAbility::Edit, AdminAbility::Delete, AdminAbility::Approve],
            self::Catalogue, self::Content => [AdminAbility::View, AdminAbility::Create, AdminAbility::Edit, AdminAbility::Delete],
            self::Tenders => AdminAbility::cases(),
            self::Reports => [AdminAbility::View],
        };
    }
}
