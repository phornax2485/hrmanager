<?php

namespace App\Filament\Resources\EmployeeVacationPeriods\Pages;

use App\Filament\Resources\EmployeeVacationPeriods\EmployeeVacationPeriodResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEmployeeVacationPeriods extends ManageRecords
{
    protected static string $resource = EmployeeVacationPeriodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
