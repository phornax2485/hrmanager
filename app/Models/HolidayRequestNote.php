<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HolidayRequestNote extends Model
{
    protected $fillable = [
        'holiday_request_id',
        'user_id',
        'message',
    ];

    public function holidayRequest(): BelongsTo
    {
        return $this->belongsTo(HolidayRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
