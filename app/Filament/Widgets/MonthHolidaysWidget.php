<?php

namespace App\Filament\Widgets;

class MonthHolidaysWidget extends BaseDashboardWidget
{
    public bool $showPersonalStatus = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.month-holidays-widget';

    protected function getViewData(): array
    {
        $user = $this->getDashboardUser();
        $items = $this->insights()->monthHolidays($user, $this->showPersonalStatus);

        return [
            'items' => $items,
            'showPersonalStatus' => $this->showPersonalStatus,
        ];
    }
}
