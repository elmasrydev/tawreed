<?php

namespace App\Enums;

/**
 * Where a tender's security deposit stands. The team records it by hand:
 * collecting it online waits on an approved payment, refund and legal mandate.
 */
enum TenderDepositStatus: string
{
    case NotRequired = 'not_required';
    case Pending = 'pending';
    case Received = 'received';
    case Refunded = 'refunded';

    public function label(): string
    {
        return __("enums.tender_deposit_status.{$this->value}");
    }

    /**
     * @return 'gray'|'info'|'success'|'warning'|'danger'
     */
    public function color(): string
    {
        return match ($this) {
            self::NotRequired => 'gray',
            self::Pending => 'warning',
            self::Received => 'success',
            self::Refunded => 'info',
        };
    }
}
