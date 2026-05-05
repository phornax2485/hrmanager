<?php

namespace App\Filament\Resources;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Resource;

abstract class BaseResource extends Resource
{
    protected static function currentPanelId(): ?string
    {
        return Filament::getCurrentPanel()?->getId();
    }

    protected static function currentUser(): ?User
    {
        return auth()->user();
    }

    protected static function onAdminPanel(): bool
    {
        return static::currentPanelId() === 'admin';
    }

    protected static function onEmployeePanel(): bool
    {
        return static::currentPanelId() === 'employee';
    }
}
