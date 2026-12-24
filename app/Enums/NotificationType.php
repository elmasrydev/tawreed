<?php

namespace App\Enums;

/**
 * The kinds of notification people receive. Every kind always reaches the
 * in-app centre; the email copy of each can be switched off.
 */
enum NotificationType: string
{
    case MatchingRfq = 'matching_rfq';
    case QuoteReceived = 'quote_received';
    case SupplierMatched = 'supplier_matched';
    case RfqUpdated = 'rfq_updated';
    case QuoteUpdated = 'quote_updated';
    case SampleUpdated = 'sample_updated';
    case AccountReviewed = 'account_reviewed';
    case SubscriptionUpdated = 'subscription_updated';
    case TenderUpdated = 'tender_updated';
    case AdminRegistration = 'admin_registration';
    case AdminDocument = 'admin_document';
    case AdminSubscription = 'admin_subscription';
    case AdminTender = 'admin_tender';
    case AdminRfq = 'admin_rfq';
    case AdminDiscount = 'admin_discount';

    public function label(): string
    {
        return __("enums.notification_type.{$this->value}");
    }

    /**
     * The kinds each role can receive, in the order the preferences list them.
     *
     * @return list<self>
     */
    public static function forRole(UserRole $role): array
    {
        return match ($role) {
            UserRole::Buyer => [self::QuoteReceived, self::RfqUpdated, self::SupplierMatched, self::SampleUpdated],
            UserRole::Supplier => [
                self::MatchingRfq, self::QuoteUpdated, self::SampleUpdated,
                self::AccountReviewed, self::SubscriptionUpdated, self::TenderUpdated,
            ],
            UserRole::Admin => [
                self::AdminRegistration, self::AdminDocument, self::AdminSubscription,
                self::AdminTender, self::AdminRfq, self::AdminDiscount,
            ],
        };
    }

    /**
     * The admin section a notification belongs to, so only admins who may act
     * on it are told.
     */
    public function adminPermission(): ?AdminPermission
    {
        return match ($this) {
            self::AdminRegistration => AdminPermission::Users,
            self::AdminDocument => AdminPermission::Suppliers,
            self::AdminSubscription => AdminPermission::Billing,
            self::AdminTender => AdminPermission::Tenders,
            self::AdminRfq => AdminPermission::Rfqs,
            self::AdminDiscount => AdminPermission::Products,
            default => null,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::MatchingRfq, self::RfqUpdated, self::AdminRfq => 'file-text',
            self::QuoteReceived, self::QuoteUpdated, self::AdminDiscount => 'tag',
            self::SupplierMatched, self::AdminRegistration => 'users',
            self::SampleUpdated => 'flask',
            self::AccountReviewed, self::AdminDocument => 'shield-check',
            self::SubscriptionUpdated, self::AdminSubscription => 'credit-card',
            self::TenderUpdated, self::AdminTender => 'award',
        };
    }
}
