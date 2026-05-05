<?php

namespace App\Notifications;

use App\Enums\HolidayRequestStatus;
use App\Models\HolidayRequest;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class HolidayRequestStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected HolidayRequest $holidayRequest,
        protected ?string $note = null,
    ) {}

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
        $approved = $this->holidayRequest->status === HolidayRequestStatus::Approved;

        return [
            'kind' => 'holiday-request-status',
            'title' => $approved ? 'Holiday request approved' : 'Holiday request rejected',
            'body' => $approved
                ? "Your change request for {$this->holidayRequest->holiday->name} was approved."
                : implode(' ', array_filter([
                    "Your change request for {$this->holidayRequest->holiday->name} was rejected.",
                    $this->note,
                ])),
            'url' => url('/employee/holidays'),
            'icon' => Heroicon::OutlinedCheckCircle,
            'color' => $approved ? 'success' : 'danger',
            'status' => $this->holidayRequest->status?->value,
        ];
    }
}
