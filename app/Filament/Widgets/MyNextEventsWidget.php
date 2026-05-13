<?php

namespace App\Filament\Widgets;

class MyNextEventsWidget extends BaseDashboardWidget
{
    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.my-next-events-widget';

    protected function getViewData(): array
    {
        $user = $this->getDashboardUser();

        return [
            'items' => $user ? $this->insights()->employeeNextEvents($user) : collect(),
        ];
    }
}
