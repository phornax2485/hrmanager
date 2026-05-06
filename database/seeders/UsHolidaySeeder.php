<?php

namespace Database\Seeders;

use App\Enums\HolidayType;
use App\Models\Holiday;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UsHolidaySeeder extends Seeder
{
    public function run(): void
    {
        $year = now()->year;
        $country = config('holidays.country', env('HOLIDAYS_COUNTRY', 'US'));
        $url = "https://date.nager.at/api/v3/PublicHolidays/{$year}/{$country}";

        try {
            $response = Http::timeout(15)->get($url);

            if ($response->failed()) {
                Log::error("Error getting holidays from API: {$response->status()}", [
                    'url' => $url,
                ]);

                return;
            }

            foreach ($response->json() as $holiday) {
                if (! data_get($holiday, 'global')) {
                    continue;
                }

                Holiday::query()->updateOrCreate(
                    ['date' => $holiday['date']],
                    [
                        'year' => (int) date('Y', strtotime($holiday['date'])),
                        'date' => $holiday['date'],
                        'name' => $holiday['name'],
                        'holiday_type' => HolidayType::Movable,
                    ],
                );
            }

            $this->command?->info("{$year} holidays for {$country} successfully saved.");
        } catch (\Throwable $exception) {
            Log::error('Error in UsHolidaySeeder: '.$exception->getMessage(), [
                'url' => $url,
            ]);
        }
    }
}
