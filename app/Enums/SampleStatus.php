<?php

namespace App\Enums;

enum SampleStatus: string
{
    case Requested = 'requested';
    case Accepted = 'accepted';
    case Declined = 'declined';

    public function label(): string
    {
        return __("enums.sample_status.{$this->value}");
    }
}
