<?php

namespace App\Enums;

enum CompanyType: string
{
    case Supplier = 'supplier';
    case Factory = 'factory';

    public function label(): string
    {
        return __("enums.company_type.{$this->value}");
    }
}
