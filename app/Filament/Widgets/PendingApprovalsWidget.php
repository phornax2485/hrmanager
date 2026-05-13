<?php

namespace App\Filament\Widgets;

class PendingApprovalsWidget extends BaseDashboardWidget
{
    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.pending-approvals-widget';

    protected function getViewData(): array
    {
        $user = $this->getDashboardUser();

        if (! $user) {
            return [
                'vacationItems' => collect(),
                'holidayItems' => collect(),
                'total' => 0,
            ];
        }

        $vacationItems = $this->insights()->pendingVacationApprovals($user);
        $holidayItems = $this->insights()->pendingHolidayApprovals($user);

        return [
            'vacationItems' => $vacationItems,
            'holidayItems' => $holidayItems,
            'total' => $vacationItems->count() + $holidayItems->count(),
        ];
    }
}
