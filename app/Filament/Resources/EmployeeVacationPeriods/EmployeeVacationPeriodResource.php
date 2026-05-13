<?php

namespace App\Filament\Resources\EmployeeVacationPeriods;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\EmployeeVacationPeriods\Pages\ManageEmployeeVacationPeriods;
use App\Models\Employee;
use App\Models\EmployeeVacationPeriod;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeVacationPeriodResource extends BaseResource
{
    protected static ?string $model = EmployeeVacationPeriod::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Vacation Periods';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return static::onAdminPanel();
    }

    public static function canViewAny(): bool
    {
        return static::onAdminPanel();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('employee_id')
                ->label('Employee')
                ->options(fn () => Employee::query()->with('user')->get()->mapWithKeys(fn (Employee $employee) => [$employee->id => $employee->user->name])->all())
                ->searchable()
                ->required(),
            TextInput::make('period_year')->numeric()->minValue(2000)->required(),
            TextInput::make('total_days')->numeric()->minValue(0)->required()->default(10),
            TextInput::make('days_used')->numeric()->minValue(0)->default(0),
            TextInput::make('days_available')->numeric()->minValue(0)->default(10),
            Toggle::make('is_active')->default(true),
            DatePicker::make('activated_at'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('employee.user'))
            ->columns([
                TextColumn::make('employee.user.name')->label('Employee')->searchable()->sortable(),
                TextColumn::make('period_year')->sortable(),
                TextColumn::make('total_days')->sortable(),
                TextColumn::make('days_used')->sortable(),
                TextColumn::make('days_available')->sortable(),
                IconColumn::make('is_active')->boolean()->label('Active'),
                TextColumn::make('activated_at')->date()->toggleable(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEmployeeVacationPeriods::route('/'),
        ];
    }
}
