<?php

namespace App\Livewire;

use App\Enums\HolidayRequestStatus;
use App\Enums\VacationRequestStatus;
use App\Filament\Resources\HolidayRequests\HolidayRequestResource;
use App\Filament\Resources\VacationRequests\VacationRequestResource;
use App\Models\HolidayRequest;
use App\Models\User;
use App\Models\VacationRequest;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Component;

class TopbarNotifications extends Component
{
    public bool $lazy = false;

    public function markAllAsRead(): void
    {
        $user = $this->getUser();

        if (! $user || $this->isAdminPanel()) {
            return;
        }

        $user->unreadNotifications()->update(['read_at' => now()]);
    }

    public function getUnreadNotificationsCount(): int
    {
        if ($this->isAdminPanel()) {
            return collect($this->getReviewerItems())->sum('count');
        }

        return $this->getUser()?->unreadNotifications()->count() ?? 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getReviewerItems(): array
    {
        $user = $this->getUser();

        if (! $user) {
            return [];
        }

        $vacationCount = $this->getVacationPendingQuery($user)->count();
        $holidayCount = $this->getHolidayPendingQuery($user)->count();

        return array_values(array_filter([
            $vacationCount > 0 ? [
                'label' => 'Vacation requests pending',
                'description' => 'Open the approval queue for vacation requests.',
                'url' => VacationRequestResource::getUrl(panel: 'admin'),
                'icon' => Heroicon::OutlinedCalendar,
                'iconColor' => 'warning',
                'badge' => $vacationCount,
                'badgeColor' => 'warning',
                'count' => $vacationCount,
            ] : null,
            $holidayCount > 0 ? [
                'label' => 'Holiday requests pending',
                'description' => 'Open the approval queue for holiday move requests.',
                'url' => HolidayRequestResource::getUrl(panel: 'admin'),
                'icon' => Heroicon::OutlinedCheckCircle,
                'iconColor' => 'primary',
                'badge' => $holidayCount,
                'badgeColor' => 'primary',
                'count' => $holidayCount,
            ] : null,
        ]));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getEmployeeItems(): array
    {
        $user = $this->getUser();

        if (! $user) {
            return [];
        }

        return $user->notifications()
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => [
                'label' => $notification->data['title'] ?? 'Notification',
                'description' => $notification->data['body'] ?? null,
                'url' => route('notifications.open', $notification),
                'icon' => $this->normalizeIcon($notification->data['icon'] ?? null),
                'iconColor' => $notification->data['color'] ?? 'gray',
                'badge' => $notification->read_at ? null : 'New',
                'badgeColor' => $notification->read_at ? 'gray' : 'primary',
                'meta' => $notification->created_at?->diffForHumans(),
            ])
            ->all();
    }

    public function render(): View
    {
        return view('livewire.topbar-notifications', [
            'isAdminPanel' => $this->isAdminPanel(),
            'items' => $this->isAdminPanel() ? $this->getReviewerItems() : $this->getEmployeeItems(),
            'unreadNotificationsCount' => $this->getUnreadNotificationsCount(),
        ]);
    }

    protected function getUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    protected function isAdminPanel(): bool
    {
        return filament()->getId() === 'admin';
    }

    protected function getVacationPendingQuery(User $user): Builder
    {
        return VacationRequest::query()
            ->pending()
            ->when(
                ! $this->canReviewAll($user),
                fn (Builder $query) => $query->whereHas(
                    'employee',
                    fn (Builder $employeeQuery) => $employeeQuery->where('supervisor_id', $user->employee?->id ?? 0),
                ),
            );
    }

    protected function getHolidayPendingQuery(User $user): Builder
    {
        return HolidayRequest::query()
            ->where('status', HolidayRequestStatus::Requested)
            ->when(
                ! $this->canReviewAll($user),
                fn (Builder $query) => $query->where('supervisor_id', $user->employee?->id ?? 0),
            );
    }

    protected function canReviewAll(User $user): bool
    {
        return $user->isAdmin() || $user->employee?->ceo();
    }

    protected function normalizeIcon(mixed $icon): Heroicon|string
    {
        if ($icon instanceof Heroicon) {
            return $icon;
        }

        if (is_string($icon) && ($heroicon = Heroicon::tryFrom($icon))) {
            return $heroicon;
        }

        return Heroicon::OutlinedBell;
    }
}
