<?php

namespace App\Console\Commands;

use App\Enums\HolidayRequestStatus;
use App\Models\HolidayRequest;
use Illuminate\Console\Command;

class MarkHolidayRequestsAsTaken extends Command
{
    protected $signature = 'holiday-requests:mark-taken';

    protected $description = 'Mark approved or confirmed holiday requests as taken once their requested date has passed.';

    public function handle(): int
    {
        $today = today()->startOfDay();
        $updatedCount = 0;

        HolidayRequest::query()
            ->whereIn('status', [HolidayRequestStatus::Approved, HolidayRequestStatus::Confirmed])
            ->whereNotNull('requested_date')
            ->whereDate('requested_date', '<=', $today)
            ->get()
            ->each(function (HolidayRequest $request) use (&$updatedCount): void {
                $request->update(['status' => HolidayRequestStatus::Taken]);
                $updatedCount++;
            });

        $this->info("Marked {$updatedCount} holiday request(s) as taken.");

        return self::SUCCESS;
    }
}
