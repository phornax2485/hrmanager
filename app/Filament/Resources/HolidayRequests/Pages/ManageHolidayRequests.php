<?php

namespace App\Filament\Resources\HolidayRequests\Pages;

use App\Filament\Resources\HolidayRequests\HolidayRequestResource;
use Filament\Resources\Pages\ManageRecords;

class ManageHolidayRequests extends ManageRecords
{
    protected static string $resource = HolidayRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
