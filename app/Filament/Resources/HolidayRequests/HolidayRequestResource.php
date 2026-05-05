<?php

namespace App\Filament\Resources\HolidayRequests;

use App\Enums\HolidayRequestStatus;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\HolidayRequests\Pages\ManageHolidayRequests;
use App\Models\HolidayRequest;
use App\Services\NotificationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HolidayRequestResource extends BaseResource
{
    protected static ?string $model = HolidayRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static ?string $navigationLabel = 'Holiday Approvals';

    public static function shouldRegisterNavigation(): bool
    {
        return static::onAdminPanel();
    }

    public static function canViewAny(): bool
    {
        return static::onAdminPanel();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                $query->with(['user', 'holiday', 'notes', 'supervisor.user']);

                $user = static::currentUser();
                $employee = $user?->employee;

                if ($user?->isAdmin() || $employee?->ceo()) {
                    return $query;
                }

                return $query->where('supervisor_id', $employee?->id ?? 0);
            })
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Employee')->searchable(),
                TextColumn::make('holiday.name')->label('Holiday')->searchable(),
                TextColumn::make('requested_date')->date(),
                TextColumn::make('status')->badge()->formatStateUsing(fn (HolidayRequestStatus|string|null $state) => $state instanceof HolidayRequestStatus ? $state->label() : $state),
                TextColumn::make('supervisor.user.name')->label('Supervisor'),
                TextColumn::make('latest_note')->label('Latest note')->state(fn (HolidayRequest $record) => $record->notes->sortByDesc('created_at')->first()?->message)->limit(40),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(HolidayRequestStatus::cases())->mapWithKeys(fn (HolidayRequestStatus $status) => [$status->value => $status->label()])->all()),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('approve')
                    ->color('success')
                    ->visible(fn (HolidayRequest $record): bool => $record->status === HolidayRequestStatus::Requested && static::canReview($record))
                    ->action(function (HolidayRequest $record): void {
                        $record->update(['status' => HolidayRequestStatus::Approved]);
                        app(NotificationService::class)->holidayApproved($record->fresh(['user', 'holiday']));
                    }),
                Action::make('reject')
                    ->color('danger')
                    ->form([
                        Textarea::make('note')->required()->rows(4),
                    ])
                    ->visible(fn (HolidayRequest $record): bool => $record->status === HolidayRequestStatus::Requested && static::canReview($record))
                    ->action(function (HolidayRequest $record, array $data): void {
                        $record->update(['status' => HolidayRequestStatus::Rejected]);
                        $record->notes()->create([
                            'user_id' => static::currentUser()?->id,
                            'message' => $data['note'],
                        ]);
                        app(NotificationService::class)->holidayRejected($record->fresh(['user', 'holiday', 'notes']));
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageHolidayRequests::route('/'),
        ];
    }

    protected static function canReview(HolidayRequest $record): bool
    {
        $user = static::currentUser();
        $employee = $user?->employee;

        return (bool) ($user?->isAdmin() || $employee?->ceo() || $record->supervisor_id === $employee?->id);
    }
}
