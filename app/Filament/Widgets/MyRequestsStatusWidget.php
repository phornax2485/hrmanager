<?php

namespace App\Filament\Widgets;

class MyRequestsStatusWidget extends BaseDashboardWidget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.my-requests-status-widget';

    protected function getViewData(): array
    {
        $user = $this->getDashboardUser();
        $groups = $user ? $this->insights()->employeeRecentRequests($user) : [
            'vacations' => collect(),
            'holidays' => collect(),
        ];

        return [
            'vacationItems' => $groups['vacations'],
            'holidayItems' => $groups['holidays'],
        ];
    }
}
