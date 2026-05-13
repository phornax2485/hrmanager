<?php

namespace App\Filament\Widgets\Concerns;

use App\Models\User;
use Filament\Facades\Filament;

trait InteractsWithDashboardUser
{
    protected function getDashboardUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }
}
