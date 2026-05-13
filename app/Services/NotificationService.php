<?php

namespace App\Services;

use App\Mail\ActionMail;
use App\Models\EmployeeVacationPeriod;
use App\Models\HolidayRequest;
use App\Models\VacationRequest;
use App\Notifications\HolidayRequestStatusNotification;
use App\Notifications\VacationPlanningAvailableNotification;
use App\Notifications\VacationRequestStatusNotification;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function vacationRequested(VacationRequest $vacationRequest): void
    {
        $recipient = $vacationRequest->employee->supervisor?->user?->email;

        if ($recipient) {
            Mail::to($recipient)->queue(new ActionMail(
                mailSubject: 'Nueva solicitud de vacaciones',
                heading: 'Nueva solicitud de vacaciones',
                lines: [
                    "{$vacationRequest->employee->user->name} solicito {$vacationRequest->days_requested} dias.",
                    "Rango: {$vacationRequest->start_date->format('Y-m-d')} a {$vacationRequest->end_date->format('Y-m-d')}.",
                ],
                actionLabel: 'Revisar solicitudes',
                actionUrl: url('/admin/vacation-requests'),
            ));
        }
    }

    public function vacationApproved(VacationRequest $vacationRequest): void
    {
        $vacationRequest->employee->user->notify(new VacationRequestStatusNotification($vacationRequest));

        Mail::to($vacationRequest->employee->user->email)->queue(new ActionMail(
            mailSubject: 'Solicitud de vacaciones aprobada',
            heading: 'Solicitud aprobada',
            lines: [
                "Tu solicitud del {$vacationRequest->start_date->format('Y-m-d')} al {$vacationRequest->end_date->format('Y-m-d')} fue aprobada.",
            ],
            actionLabel: 'Ver mis vacaciones',
            actionUrl: url('/employee/vacation-requests'),
        ));
    }

    public function vacationRejected(VacationRequest $vacationRequest): void
    {
        $vacationRequest->employee->user->notify(new VacationRequestStatusNotification($vacationRequest));

        Mail::to($vacationRequest->employee->user->email)->queue(new ActionMail(
            mailSubject: 'Solicitud de vacaciones rechazada',
            heading: 'Solicitud rechazada',
            lines: [
                'Tu solicitud fue rechazada.',
                $vacationRequest->rejection_reason ?: 'No se incluyo motivo.',
            ],
            actionLabel: 'Revisar y reenviar',
            actionUrl: url('/employee/vacation-requests'),
        ));
    }

    public function holidayRequested(HolidayRequest $holidayRequest): void
    {
        $recipient = $holidayRequest->supervisor?->user?->email;

        if ($recipient) {
            Mail::to($recipient)->queue(new ActionMail(
                mailSubject: 'Nueva solicitud de cambio de feriado',
                heading: 'Nueva solicitud de feriado',
                lines: [
                    "{$holidayRequest->user->name} solicito mover {$holidayRequest->holiday->name}.",
                    "Nueva fecha: {$holidayRequest->requested_date?->format('Y-m-d')}.",
                ],
                actionLabel: 'Revisar solicitudes',
                actionUrl: url('/admin/holiday-requests'),
            ));
        }
    }

    public function holidayApproved(HolidayRequest $holidayRequest): void
    {
        $holidayRequest->user->notify(new HolidayRequestStatusNotification($holidayRequest));

        Mail::to($holidayRequest->user->email)->queue(new ActionMail(
            mailSubject: 'Cambio de feriado aprobado',
            heading: 'Solicitud aprobada',
            lines: [
                "Tu cambio para {$holidayRequest->holiday->name} fue aprobado.",
            ],
            actionLabel: 'Ver mis feriados',
            actionUrl: url('/employee/holidays'),
        ));
    }

    public function holidayRejected(HolidayRequest $holidayRequest): void
    {
        $lastNote = $holidayRequest->notes()->latest()->value('message');
        $holidayRequest->user->notify(new HolidayRequestStatusNotification($holidayRequest, $lastNote));

        Mail::to($holidayRequest->user->email)->queue(new ActionMail(
            mailSubject: 'Cambio de feriado rechazado',
            heading: 'Solicitud rechazada',
            lines: array_values(array_filter([
                "Tu cambio para {$holidayRequest->holiday->name} fue rechazado.",
                $lastNote,
            ])),
            actionLabel: 'Revisar y reenviar',
            actionUrl: url('/employee/holidays'),
        ));
    }

    public function vacationPlanningAvailable(EmployeeVacationPeriod $vacationPeriod): void
    {
        $vacationPeriod->employee->user?->notify(new VacationPlanningAvailableNotification($vacationPeriod));
    }
}
