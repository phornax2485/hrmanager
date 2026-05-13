<?php

namespace App\Filament\Resources\Holidays;

use App\Enums\HolidayRequestStatus;
use App\Enums\VacationRequestStatus;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Holidays\Pages\ManageHolidays;
use App\Models\Holiday;
use App\Models\HolidayRequest;
use App\Models\VacationRequest;
use App\Services\NotificationService;
use App\Services\SupervisorResolver;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HolidayResource extends BaseResource
{
    protected static ?string $model = Holiday::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCake;

    public static function getNavigationLabel(): string
    {
        return static::onEmployeePanel() ? 'My Holidays' : 'Holidays';
    }

    public static function getNavigationSort(): ?int
    {
        return static::onAdminPanel() ? 3 : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            DatePicker::make('date')->required(),
            Toggle::make('is_movable')
                ->label('Is movable')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                if (static::onEmployeePanel()) {
                    $query
                        ->where('year', now()->year)
                        ->with(['requests' => fn ($requestQuery) => $requestQuery
                            ->where('user_id', static::currentUser()?->id ?? 0)
                            ->with(['notes.user', 'supervisor.user', 'holiday'])]);
                }

                return $query->orderBy('date');
            })
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('name')->searchable(),
                IconColumn::make('is_movable')->label('Movable')->boolean(),
                TextColumn::make('request_status')
                    ->label('Request status')
                    ->state(fn (Holiday $record) => static::requestForCurrentUser($record)?->status?->label())
                    ->visible(fn () => static::onEmployeePanel()),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make()->visible(fn () => static::onAdminPanel()),
                DeleteAction::make()->visible(fn () => static::onAdminPanel()),
                Action::make('confirm')
                    ->visible(fn (Holiday $record): bool => static::onEmployeePanel() && $record->movable() && blank(static::requestForCurrentUser($record)))
                    ->action(function (Holiday $record): void {
                        $employee = static::currentUser()?->employee;

                        if (! $employee) {
                            return;
                        }

                        HolidayRequest::query()->create([
                            'user_id' => static::currentUser()->id,
                            'holiday_id' => $record->id,
                            'requested_date' => $record->date,
                            'status' => HolidayRequestStatus::Confirmed,
                            'supervisor_id' => app(SupervisorResolver::class)->resolveFor($employee)?->id,
                        ]);
                    }),
                Action::make('move')
                    ->visible(fn (Holiday $record): bool => static::onEmployeePanel() && blank(static::requestForCurrentUser($record)) && $record->movable() && ! $record->weekend())
                    ->form([
                        DatePicker::make('requested_date')->required(),
                        Textarea::make('note')->rows(4),
                    ])
                    ->action(function (Holiday $record, array $data): void {
                        $employee = static::currentUser()?->employee;

                        if (! $employee) {
                            return;
                        }

                        $requestedDate = Carbon::parse($data['requested_date']);
                        static::validateMoveRequestOrNotify($record, $requestedDate);

                        $request = HolidayRequest::query()->create([
                            'user_id' => static::currentUser()->id,
                            'holiday_id' => $record->id,
                            'requested_date' => $requestedDate->toDateString(),
                            'status' => HolidayRequestStatus::Requested,
                            'supervisor_id' => app(SupervisorResolver::class)->resolveFor($employee)?->id,
                        ]);

                        if (filled($data['note'] ?? null)) {
                            $request->notes()->create([
                                'user_id' => static::currentUser()->id,
                                'message' => $data['note'],
                            ]);
                        }

                        app(NotificationService::class)->holidayRequested($request->fresh(['user', 'holiday', 'supervisor.user']));
                    }),
                Action::make('cancel_confirmation')
                    ->color('gray')
                    ->visible(fn (Holiday $record): bool => $record->movable()
                        && $record->date->gte(today()->startOfDay())
                        && static::requestForCurrentUser($record)?->status === HolidayRequestStatus::Confirmed)
                    ->action(function (Holiday $record): void {
                        static::validateCancelConfirmationOrNotify($record);

                        static::requestForCurrentUser($record)?->delete();
                    }),
                Action::make('cancel_request')
                    ->color('gray')
                    ->visible(fn (Holiday $record): bool => $record->movable() && in_array(static::requestForCurrentUser($record)?->status, [HolidayRequestStatus::Rejected, HolidayRequestStatus::Requested], true))
                    ->action(fn (Holiday $record) => static::requestForCurrentUser($record)?->delete()),
                Action::make('review')
                    ->visible(fn (Holiday $record): bool => $record->movable() && static::requestForCurrentUser($record)?->status === HolidayRequestStatus::Rejected)
                    ->modalWidth('4xl')
                    ->modalHeading('Review holiday move request')
                    ->modalContent(function (Holiday $record): View {
                        return view('filament.employee.holidays.review-request-summary', [
                            'holiday' => $record,
                            'request' => static::requestForCurrentUser($record),
                        ]);
                    })
                    ->form([
                        DatePicker::make('requested_date')->required(),
                        Textarea::make('note')->rows(4)->required(),
                    ])
                    ->action(function (Holiday $record, array $data): void {
                        $request = static::requestForCurrentUser($record);

                        if (! $request) {
                            return;
                        }

                        $requestedDate = Carbon::parse($data['requested_date']);
                        static::validateMoveRequestOrNotify($record, $requestedDate, excludeRejected: true);

                        $request->update([
                            'requested_date' => $requestedDate->toDateString(),
                            'status' => HolidayRequestStatus::Requested,
                        ]);

                        $request->notes()->create([
                            'user_id' => static::currentUser()->id,
                            'message' => $data['note'],
                        ]);

                        app(NotificationService::class)->holidayRequested($request->fresh(['user', 'holiday', 'supervisor.user']));
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function canCreate(): bool
    {
        return static::onAdminPanel();
    }

    public static function canEdit(Model $record): bool
    {
        return static::onAdminPanel();
    }

    public static function canDelete(Model $record): bool
    {
        return static::onAdminPanel();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageHolidays::route('/'),
        ];
    }

    protected static function requestForCurrentUser(Holiday $holiday): ?HolidayRequest
    {
        if (! static::onEmployeePanel()) {
            return null;
        }

        if ($holiday->relationLoaded('requests')) {
            return $holiday->requests->first();
        }

        return $holiday->requests()
            ->where('user_id', static::currentUser()?->id)
            ->with(['notes.user', 'supervisor.user', 'holiday'])
            ->first();
    }

    protected static function validateMoveRequestOrNotify(Holiday $holiday, Carbon $requestedDate, bool $excludeRejected = false): void
    {
        try {
            static::validateMoveRequest($holiday, $requestedDate, $excludeRejected);
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('Unable to move holiday')
                ->body(collect($exception->errors())->flatten()->first() ?? 'The selected date is not valid for this holiday move request.')
                ->send();

            throw $exception;
        }
    }

    protected static function validateCancelConfirmationOrNotify(Holiday $holiday): void
    {
        try {
            static::validateCancelConfirmation($holiday);
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('Unable to cancel confirmation')
                ->body(collect($exception->errors())->flatten()->first() ?? 'This holiday confirmation can no longer be canceled.')
                ->send();

            throw $exception;
        }
    }

    protected static function validateMoveRequest(Holiday $holiday, Carbon $requestedDate, bool $excludeRejected = false): void
    {
        if ($requestedDate->isPast() || $requestedDate->isToday()) {
            throw ValidationException::withMessages(['requested_date' => 'The requested date must be in the future.']);
        }

        if ($requestedDate->isWeekend()) {
            throw ValidationException::withMessages(['requested_date' => 'The requested date cannot be on a weekend.']);
        }

        if ($requestedDate->toDateString() === $holiday->date->toDateString()) {
            throw ValidationException::withMessages(['requested_date' => 'The requested date must differ from the original holiday date.']);
        }

        if (Holiday::query()->whereDate('date', $requestedDate)->exists()) {
            throw ValidationException::withMessages(['requested_date' => 'The requested date cannot overlap another holiday.']);
        }

        $employee = static::currentUser()?->employee;

        if ($employee && VacationRequest::query()
            ->where('employee_id', $employee->id)
            ->whereDate('start_date', '<=', $requestedDate)
            ->whereDate('end_date', '>=', $requestedDate)
            ->whereIn('status', [
                VacationRequestStatus::Pending,
                VacationRequestStatus::Approved,
                VacationRequestStatus::Taken,
            ])
            ->exists()) {
            throw ValidationException::withMessages([
                'requested_date' => 'The selected date overlaps a vacation request that is pending, approved, or already taken.',
            ]);
        }

        $query = HolidayRequest::query()
            ->where('user_id', static::currentUser()?->id)
            ->whereDate('requested_date', $requestedDate);

        if ($excludeRejected) {
            $query->where('status', '!=', HolidayRequestStatus::Rejected);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages(['requested_date' => 'That date has already been requested.']);
        }
    }

    protected static function validateCancelConfirmation(Holiday $holiday): void
    {
        if ($holiday->date->lt(today()->startOfDay())) {
            throw ValidationException::withMessages([
                'holiday' => 'You cannot cancel the confirmation of a holiday with a date earlier than today.',
            ]);
        }
    }
}
