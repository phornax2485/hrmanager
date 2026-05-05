<?php

namespace App\Models;

use App\Enums\HolidayRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class HolidayRequest extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'holiday_id',
        'requested_date',
        'status',
        'supervisor_id',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'status' => HolidayRequestStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (HolidayRequest $request): void {
            $request->uuid ??= (string) Str::uuid();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function holiday(): BelongsTo
    {
        return $this->belongsTo(Holiday::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(HolidayRequestNote::class);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopePendingForSupervisor(Builder $query, int $supervisorId): Builder
    {
        return $query->where('supervisor_id', $supervisorId)->where('status', HolidayRequestStatus::Requested);
    }
}
