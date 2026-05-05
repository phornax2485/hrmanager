<?php

namespace App\Filament\Resources\Employees;

use App\Enums\EmployeeStatus;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Employees\Pages\ManageEmployees;
use App\Models\Employee;
use App\Models\JobTitle;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeResource extends BaseResource
{
    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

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
            Select::make('user_id')
                ->label('User')
                ->options(fn () => User::query()->orderBy('name')->pluck('email', 'id')->all())
                ->searchable()
                ->required(),
            Select::make('job_title_id')
                ->label('Job title')
                ->options(fn () => JobTitle::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->required(),
            Select::make('supervisor_id')
                ->label('Supervisor')
                ->options(fn () => Employee::query()->with('user')->get()->mapWithKeys(fn (Employee $employee) => [$employee->id => $employee->user->name])->all())
                ->searchable(),
            DatePicker::make('hire_date')->required(),
            Select::make('status')
                ->options(collect(EmployeeStatus::cases())->mapWithKeys(fn (EmployeeStatus $status) => [$status->value => $status->label()])->all())
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'jobTitle', 'supervisor.user']))
            ->columns([
                TextColumn::make('user.name')->label('Employee')->searchable()->sortable(),
                TextColumn::make('user.email')->searchable(),
                TextColumn::make('jobTitle.name')->label('Job title')->sortable(),
                TextColumn::make('supervisor.user.name')->label('Supervisor')->toggleable(),
                TextColumn::make('hire_date')->date()->sortable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn (EmployeeStatus|string|null $state) => $state instanceof EmployeeStatus ? $state->label() : $state),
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
            'index' => ManageEmployees::route('/'),
        ];
    }
}
