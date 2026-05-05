<?php

namespace App\Notifications;

use App\Enums\VacationRequestStatus;
use App\Models\VacationRequest;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VacationRequestStatusNotification extends Notification
{
    use Queueable;

    public function __construct(protected VacationRequest $vacationRequest) {}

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
        $approved = $this->vacationRequest->status === VacationRequestStatus::Approved;

        return [
            'kind' => 'vacation-request-status',
            'title' => $approved ? 'Vacation request approved' : 'Vacation request rejected',
            'body' => $approved
                ? "Your vacation request from {$this->vacationRequest->start_date->format('Y-m-d')} to {$this->vacationRequest->end_date->format('Y-m-d')} was approved."
                : 'Your vacation request was rejected. Review the details and submit it again if needed.',
            'url' => url('/employee/vacation-requests'),
            'icon' => Heroicon::OutlinedCalendar,
            'color' => $approved ? 'success' : 'danger',
            'status' => $this->vacationRequest->status?->value,
        ];
    }
}
