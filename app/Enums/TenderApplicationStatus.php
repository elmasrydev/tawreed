<?php

namespace App\Enums;

enum TenderApplicationStatus: string
{
    case New = 'new';
    case UnderReview = 'under_review';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __("enums.tender_application_status.{$this->value}");
    }

    /**
     * @return 'gray'|'info'|'success'|'warning'|'danger'
     */
    public function color(): string
    {
        return match ($this) {
            self::New => 'info',
            self::UnderReview => 'warning',
            self::InProgress => 'warning',
            self::Completed => 'success',
            self::Rejected => 'danger',
        };
    }
}
