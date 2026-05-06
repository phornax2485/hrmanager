<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
