<?php

namespace App\Filament\Widgets;

class UpcomingAbsencesWidget extends BaseDashboardWidget
{
    protected static ?int $sort = 4;

    protected string $view = 'filament.widgets.upcoming-absences-widget';

    protected function getViewData(): array
    {
        $user = $this->getDashboardUser();
        $items = $user ? $this->insights()->upcomingAbsences($user)->take(8) : collect();

        return [
            'items' => $items,
        ];
    }
}
