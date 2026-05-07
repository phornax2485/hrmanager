<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Holiday extends Model
{
    protected $fillable = [
        'year',
        'date',
        'name',
        'is_movable',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_movable' => 'bool',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $holiday): void {
            if (blank($holiday->date)) {
                return;
            }

            $holiday->year = Carbon::parse($holiday->date)->year;
        });
    }

    public function requests(): HasMany
    {
        return $this->hasMany(HolidayRequest::class);
    }

    public function movable(): bool
    {
        return $this->is_movable;
    }

    public function fixed(): bool
    {
        return ! $this->is_movable;
    }

    public function weekend(): bool
    {
        return $this->date->isWeekend();
    }
}
