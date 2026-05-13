<?php

namespace App\Filament\Resources\VacationRequests;

use App\Enums\VacationRequestStatus;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\VacationRequests\Pages\ManageVacationRequests;
use App\Models\EmployeeVacationPeriod;
use App\Models\VacationRequest;
use App\Services\NotificationService;
use App\Services\SupervisorResolver;
use App\Services\VacationCalculatorService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class VacationRequestResource extends BaseResource
{
    protected static ?string $model = VacationRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    public static function getNavigationLabel(): string
    {
        return static::onEmployeePanel() ? 'My Vacations' : 'Vacation Requests';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return in_array(static::currentPanelId(), ['admin', 'employee'], true);
    }

    public static function getNavigationSort(): ?int
    {
        return static::onAdminPanel() ? 2 : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('employee_vacation_period_id')
                ->label('Vacation period')
                ->options(fn () => static::vacationPeriodOptions())
                ->searchable()
                ->required(),
            DatePicker::make('start_date')->required(),
            TextInput::make('days_requested')->numeric()->minValue(1)->required(),
            Textarea::make('reason')->rows(4),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Request Overview')
                ->description('Summary of the vacation request.')
                ->components([
                    Grid::make(2)->schema([
                        TextEntry::make('employee.user.name')
                            ->label('Employee')
                            ->icon(Heroicon::OutlinedUser)
                            ->visible(fn () => static::onAdminPanel()),
                        TextEntry::make('vacationPeriod.period_year')
                            ->label('Vacation period')
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->weight('semibold'),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (VacationRequestStatus|string|null $state) => $state instanceof VacationRequestStatus ? $state->label() : $state),
                        TextEntry::make('approver.user.name')
                            ->label('Reviewed by')
                            ->placeholder('Pending review')
                            ->icon(Heroicon::OutlinedUserCircle),
                    ]),
                ]),
            Section::make('Dates')
                ->description('Requested vacation window and duration.')
                ->components([
                    Grid::make(3)->schema([
                        TextEntry::make('start_date')
                            ->label('Start date')
                            ->date('F j, Y')
                            ->icon(Heroicon::OutlinedCalendar),
                        TextEntry::make('end_date')
                            ->label('End date')
                            ->date('F j, Y')
                            ->icon(Heroicon::OutlinedCalendar),
                        TextEntry::make('days_requested')
                            ->label('Days requested')
                            ->badge(),
                    ]),
                ]),
            Section::make('Notes')
                ->components([
                    TextEntry::make('reason')
                        ->label('Reason')
                        ->placeholder('No reason provided')
                        ->columnSpanFull(),
                    TextEntry::make('rejection_reason')
                        ->label('Rejection reason')
                        ->placeholder('Not rejected')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                $query->with(['employee.user', 'employee.supervisor.user', 'vacationPeriod', 'approver.user']);

                if (static::onEmployeePanel()) {
                    return $query->where('employee_id', static::currentUser()?->employee?->id ?? 0);
                }

                $user = static::currentUser();
                $employee = $user?->employee;

                if ($user?->isAdmin() || $employee?->ceo()) {
                    return $query;
                }

                return $query->whereHas('employee', fn (Builder $employeeQuery) => $employeeQuery->where('supervisor_id', $employee?->id ?? 0));
            })
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('employee.user.name')->label('Employee')->searchable()->visible(fn () => static::onAdminPanel()),
                TextColumn::make('vacationPeriod.period_year')->label('Period'),
                TextColumn::make('start_date')->date()->sortable(),
                TextColumn::make('end_date')->date()->sortable(),
                TextColumn::make('days_requested')->sortable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn (VacationRequestStatus|string|null $state) => $state instanceof VacationRequestStatus ? $state->label() : $state),
                TextColumn::make('approver.user.name')->label('Reviewed by')->toggleable(),
                TextColumn::make('rejection_reason')->limit(40)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(VacationRequestStatus::cases())->mapWithKeys(fn (VacationRequestStatus $status) => [$status->value => $status->label()])->all()),
            ])
            ->recordActions([
                ViewAction::make()->modalWidth('4xl'),
                EditAction::make()
                    ->visible(fn (VacationRequest $record): bool => static::onEmployeePanel() && $record->status === VacationRequestStatus::Rejected)
                    ->fillForm(fn (VacationRequest $record): array => [
                        'employee_vacation_period_id' => $record->employee_vacation_period_id,
                        'start_date' => $record->start_date?->toDateString(),
                        'days_requested' => $record->days_requested,
                        'reason' => $record->reason,
                    ])
                    ->using(function (VacationRequest $record, array $data): Model {
                        return static::saveEmployeeRequest($data, $record);
                    })
                    ->modalWidth('2xl'),
                Action::make('cancel')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (VacationRequest $record): bool => static::onEmployeePanel() && $record->cancellable())
                    ->action(function (VacationRequest $record): void {
                        $record->update(['status' => VacationRequestStatus::Cancelled]);
                        $record->vacationPeriod->refreshAvailability();
                    }),
                Action::make('approve')
                    ->color('success')
                    ->visible(fn (VacationRequest $record): bool => static::onAdminPanel() && $record->status === VacationRequestStatus::Pending && static::canReview($record))
                    ->action(function (VacationRequest $record): void {
                        if ($record->status !== VacationRequestStatus::Pending) {
                            return;
                        }

                        $record->update([
                            'status' => VacationRequestStatus::Approved,
                            'approved_by_id' => static::currentUser()?->employee?->id,
                            'approved_at' => now(),
                            'rejection_reason' => null,
                        ]);

                        $record->vacationPeriod->refreshAvailability();
                        app(NotificationService::class)->vacationApproved($record->fresh(['employee.user', 'vacationPeriod']));
                    }),
                Action::make('reject')
                    ->color('danger')
                    ->form([
                        Textarea::make('rejection_reason')->required()->rows(4),
                    ])
                    ->visible(fn (VacationRequest $record): bool => static::onAdminPanel() && $record->status === VacationRequestStatus::Pending && static::canReview($record))
                    ->action(function (VacationRequest $record, array $data): void {
                        if ($record->status !== VacationRequestStatus::Pending) {
                            return;
                        }

                        $record->update([
                            'status' => VacationRequestStatus::Rejected,
                            'approved_by_id' => static::currentUser()?->employee?->id,
                            'approved_at' => now(),
                            'rejection_reason' => $data['rejection_reason'],
                        ]);

                        $record->vacationPeriod->refreshAvailability();
                        app(NotificationService::class)->vacationRejected($record->fresh(['employee.user']));
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function canCreate(): bool
    {
        return static::onEmployeePanel() && filled(static::currentUser()?->employee);
    }

    public static function canEdit(Model $record): bool
    {
        return static::onEmployeePanel()
            && $record instanceof VacationRequest
            && $record->employee_id === static::currentUser()?->employee?->id
            && $record->status === VacationRequestStatus::Rejected;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVacationRequests::route('/'),
        ];
    }

    public static function createForCurrentEmployee(array $data): VacationRequest
    {
        return static::saveEmployeeRequest($data);
    }

    protected static function saveEmployeeRequest(array $data, ?VacationRequest $record = null): VacationRequest
    {
        $employee = static::currentUser()?->employee;

        if (! $employee) {
            static::throwValidationError('employee_vacation_period_id', 'No employee profile is linked to this user.');
        }

        $period = EmployeeVacationPeriod::query()
            ->whereKey($data['employee_vacation_period_id'])
            ->where('employee_id', $employee->id)
            ->where('is_active', true)
            ->first();

        if (! $period) {
            static::throwValidationError('employee_vacation_period_id', 'The selected vacation period is invalid.');
        }

        $startDate = Carbon::parse($data['start_date']);
        $daysRequested = (int) $data['days_requested'];
        $calculator = app(VacationCalculatorService::class);

        if ($startDate->isBefore(today())) {
            static::throwValidationError('start_date', 'The start date cannot be earlier than today.');
        }

        if (! $calculator->isBusinessDay($startDate, $employee)) {
            static::throwValidationError('start_date', 'The start date must be a business day.');
        }

        $availableValidation = $calculator->validateAvailableDays($employee, $period, $daysRequested, $record);

        if (! $availableValidation['valid']) {
            static::throwValidationError('days_requested', $availableValidation['message']);
        }

        $dateValidation = $calculator->validateVacationDates($startDate, $daysRequested, $employee, $record);

        if (! $dateValidation['valid']) {
            static::throwValidationError('start_date', $dateValidation['message'].' '.implode(', ', $dateValidation['conflicts']));
        }

        $supervisor = app(SupervisorResolver::class)->resolveFor($employee);

        if (! $supervisor) {
            static::throwValidationError('employee_vacation_period_id', 'No supervisor is configured for this employee.');
        }

        $vacationRequest = $record ?? new VacationRequest;
        $vacationRequest->fill([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'start_date' => $startDate->toDateString(),
            'end_date' => $calculator->calculateEndDate($startDate, $daysRequested, $employee)->toDateString(),
            'days_requested' => $daysRequested,
            'reason' => $data['reason'] ?? null,
            'status' => VacationRequestStatus::Pending,
            'approved_by_id' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ]);
        $vacationRequest->save();

        $period->refreshAvailability();
        app(NotificationService::class)->vacationRequested($vacationRequest->fresh(['employee.user', 'employee.supervisor.user', 'vacationPeriod']));

        return $vacationRequest;
    }

    protected static function vacationPeriodOptions(): array
    {
        $employee = static::currentUser()?->employee;

        if (! $employee) {
            return [];
        }

        $calculator = app(VacationCalculatorService::class);

        return EmployeeVacationPeriod::query()
            ->where('employee_id', $employee->id)
            ->where('is_active', true)
            ->orderByDesc('period_year')
            ->get()
            ->mapWithKeys(fn (EmployeeVacationPeriod $period) => [
                $period->id => "{$period->period_year} ({$calculator->availableDays($employee, $period->period_year)} days available)",
            ])
            ->all();
    }

    protected static function canReview(VacationRequest $record): bool
    {
        $user = static::currentUser();
        $employee = $user?->employee;

        return (bool) ($user?->isAdmin() || $employee?->ceo() || $record->employee->supervisor_id === $employee?->id);
    }

    protected static function throwValidationError(string $field, string $message): never
    {
        Notification::make()
            ->danger()
            ->title('Vacation request could not be saved')
            ->body($message)
            ->send();

        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
