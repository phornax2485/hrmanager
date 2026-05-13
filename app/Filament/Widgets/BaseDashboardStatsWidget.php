<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardUser;
use App\Services\DashboardInsightsService;
use Filament\Widgets\StatsOverviewWidget;

abstract class BaseDashboardStatsWidget extends StatsOverviewWidget
{
    use InteractsWithDashboardUser;

    protected static bool $isDiscovered = false;

    protected function insights(): DashboardInsightsService
    {
        return app(DashboardInsightsService::class);
    }
}
