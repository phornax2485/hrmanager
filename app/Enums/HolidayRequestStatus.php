<?php

namespace App\Enums;

enum HolidayRequestStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Taken = 'taken';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
