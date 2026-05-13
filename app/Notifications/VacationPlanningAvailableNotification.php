<?php

namespace App\Notifications;

use App\Models\EmployeeVacationPeriod;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VacationPlanningAvailableNotification extends Notification
{
    use Queueable;

    public function __construct(protected EmployeeVacationPeriod $vacationPeriod) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'vacation-planning-available',
            'title' => 'Vacation planning available',
            'body' => "You can now plan your vacations for the {$this->vacationPeriod->period_year} period.",
            'url' => url('/employee/vacation-requests'),
            'icon' => Heroicon::OutlinedCalendarDays,
            'color' => 'success',
            'period_year' => $this->vacationPeriod->period_year,
        ];
    }
}
