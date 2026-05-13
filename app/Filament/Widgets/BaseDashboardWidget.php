<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardUser;
use App\Services\DashboardInsightsService;
use Filament\Widgets\Widget;

abstract class BaseDashboardWidget extends Widget
{
    use InteractsWithDashboardUser;

    protected static bool $isDiscovered = false;

    protected function insights(): DashboardInsightsService
    {
        return app(DashboardInsightsService::class);
    }
}
