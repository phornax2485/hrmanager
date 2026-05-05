<?php

namespace Database\Seeders;

use App\Enums\HolidayType;
use App\Models\Holiday;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class UsHolidaySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([now()->year, now()->addYear()->year] as $year) {
            foreach ($this->holidaysForYear($year) as $holiday) {
                Holiday::query()->updateOrCreate(
                    ['date' => $holiday['date']],
                    $holiday,
                );
            }
        }
    }

    private function holidaysForYear(int $year): array
    {
        return [
            $this->fixed($year, '01-01', "New Year's Day"),
            $this->nthWeekday($year, 1, Carbon::MONDAY, 3, 'Martin Luther King Jr. Day'),
            $this->nthWeekday($year, 2, Carbon::MONDAY, 3, "Washington's Birthday"),
            $this->lastWeekday($year, 5, Carbon::MONDAY, 'Memorial Day'),
            $this->fixed($year, '07-04', 'Independence Day'),
            $this->nthWeekday($year, 9, Carbon::MONDAY, 1, 'Labor Day'),
            $this->nthWeekday($year, 10, Carbon::MONDAY, 2, 'Columbus Day'),
            $this->fixed($year, '11-11', 'Veterans Day'),
            $this->nthWeekday($year, 11, Carbon::THURSDAY, 4, 'Thanksgiving Day'),
            $this->fixed($year, '12-25', 'Christmas Day'),
        ];
    }

    private function fixed(int $year, string $monthDay, string $name): array
    {
        return [
            'year' => $year,
            'date' => Carbon::createFromFormat('Y-m-d', "{$year}-{$monthDay}")->toDateString(),
            'name' => $name,
            'holiday_type' => HolidayType::Fixed,
        ];
    }

    private function nthWeekday(int $year, int $month, int $weekday, int $nth, string $name): array
    {
        $date = Carbon::create($year, $month, 1);

        while ($date->dayOfWeek !== $weekday) {
            $date->addDay();
        }

        $date->addWeeks($nth - 1);

        return [
            'year' => $year,
            'date' => $date->toDateString(),
            'name' => $name,
            'holiday_type' => HolidayType::Movable,
        ];
    }

    private function lastWeekday(int $year, int $month, int $weekday, string $name): array
    {
        $date = Carbon::create($year, $month, 1)->endOfMonth();

        while ($date->dayOfWeek !== $weekday) {
            $date->subDay();
        }

        return [
            'year' => $year,
            'date' => $date->toDateString(),
            'name' => $name,
            'holiday_type' => HolidayType::Movable,
        ];
    }
}
