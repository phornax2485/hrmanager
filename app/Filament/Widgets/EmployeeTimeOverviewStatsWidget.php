<?php

namespace App\Filament\Widgets;

use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EmployeeTimeOverviewStatsWidget extends BaseDashboardStatsWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'My time overview';

    protected ?string $description = 'A clean snapshot of availability, requests, and what is coming next.';

    protected function getStats(): array
    {
        $user = $this->getDashboardUser();

        if (! $user) {
            return [];
        }

        return [
            Stat::make('Available vacation days', $this->insights()->availableVacationDays($user))
                ->description('Current active period')
                ->descriptionIcon(Heroicon::OutlinedSparkles, IconPosition::Before)
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('success'),
            Stat::make('Pending vacations', $this->insights()->pendingVacationRequests($user))
                ->description('Waiting for review')
                ->descriptionIcon(Heroicon::OutlinedClock, IconPosition::Before)
                ->icon(Heroicon::OutlinedCalendar)
                ->color('warning'),
            Stat::make('Holidays this month', $this->insights()->upcomingHolidaysThisMonthCount())
                ->description('Upcoming official holidays')
                ->descriptionIcon(Heroicon::OutlinedCake, IconPosition::Before)
                ->icon(Heroicon::OutlinedCake)
                ->color('primary'),
            Stat::make('Needs attention', $this->insights()->employeeNeedsAttentionCount($user))
                ->description('Rejected requests to revisit')
                ->descriptionIcon(Heroicon::OutlinedExclamationCircle, IconPosition::Before)
                ->icon(Heroicon::OutlinedBellAlert)
                ->color('danger'),
        ];
    }
}
