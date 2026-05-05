<?php

namespace App\Models;

use App\Enums\HolidayType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Holiday extends Model
{
    protected $fillable = [
        'year',
        'date',
        'name',
        'holiday_type',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'holiday_type' => HolidayType::class,
        ];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(HolidayRequest::class);
    }

    public function movable(): bool
    {
        return $this->holiday_type === HolidayType::Movable;
    }

    public function fixed(): bool
    {
        return $this->holiday_type === HolidayType::Fixed;
    }

    public function weekend(): bool
    {
        return $this->date->isWeekend();
    }
}
