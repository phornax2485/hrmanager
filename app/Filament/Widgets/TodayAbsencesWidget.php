<?php

namespace App\Filament\Widgets;

class TodayAbsencesWidget extends BaseDashboardWidget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.today-absences-widget';

    protected function getViewData(): array
    {
        $user = $this->getDashboardUser();
        $items = $user ? $this->insights()->todayAbsences($user) : collect();

        return [
            'items' => $items,
            'total' => $items->count(),
        ];
    }
}
