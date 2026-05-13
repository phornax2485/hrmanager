<?php

namespace App\Filament\Widgets;

use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOperationsStatsWidget extends BaseDashboardStatsWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Operations snapshot';

    protected ?string $description = 'What needs attention today across approvals and availability.';

    protected function getStats(): array
    {
        $user = $this->getDashboardUser();

        if (! $user) {
            return [];
        }

        $vacationPending = $this->insights()->pendingVacationCount($user);
        $holidayPending = $this->insights()->pendingHolidayCount($user);
        $absentToday = $this->insights()->todayAbsences($user)->count();
        $upcomingAbsences = $this->insights()->upcomingAbsences($user)->count();

        return [
            Stat::make('Vacation approvals', $vacationPending)
                ->description('Pending review')
                ->descriptionIcon(Heroicon::OutlinedClock, IconPosition::Before)
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('warning'),
            Stat::make('Holiday approvals', $holidayPending)
                ->description('Move requests waiting')
                ->descriptionIcon(Heroicon::OutlinedArrowPathRoundedSquare, IconPosition::Before)
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('primary'),
            Stat::make('Absent today', $absentToday)
                ->description('Vacations or confirmed days off')
                ->descriptionIcon(Heroicon::OutlinedUsers, IconPosition::Before)
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('success'),
            Stat::make('Next 7 days', $upcomingAbsences)
                ->description('Upcoming absences')
                ->descriptionIcon(Heroicon::OutlinedArrowTrendingUp, IconPosition::Before)
                ->icon(Heroicon::OutlinedCalendar)
                ->color('gray'),
        ];
    }
}
