<?php

namespace App\Enums;

/**
 * How a supplier paid for a plan outside the site, as recorded by an admin.
 */
enum ManualPaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case InstaPay = 'instapay';
    case Wallet = 'wallet';

    public function label(): string
    {
        return __("enums.manual_payment_method.{$this->value}");
    }
}
