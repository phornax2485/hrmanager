<?php

namespace Database\Seeders;

use App\Models\Holiday;
use App\Models\Setting;
use RuntimeException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UsHolidaySeeder extends Seeder
{
    public function run(): void
    {
        $year = now()->year;
        $country = Setting::getValue('default_holiday_country', config('holidays.country', env('HOLIDAYS_COUNTRY', 'US')));
        $url = "https://date.nager.at/api/v3/PublicHolidays/{$year}/{$country}";

        try {
            $response = Http::timeout(15)->get($url);

            if ($response->failed()) {
                $message = "Error getting holidays from API: {$response->status()}";

                Log::error($message, [
                    'url' => $url,
                ]);
                $this->command?->error($message);

                throw new RuntimeException($message);
            }

            $saved = 0;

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
                        'is_movable' => true,
                    ],
                );

                $saved++;
            }

            if ($saved === 0) {
                $message = "No global holidays were returned by the API for {$year} / {$country}.";

                Log::warning($message, ['url' => $url]);
                $this->command?->warn($message);

                throw new RuntimeException($message);
            }

            $this->command?->info("{$saved} holidays for {$year} / {$country} successfully saved.");
        } catch (\Throwable $exception) {
            Log::error('Error in UsHolidaySeeder: '.$exception->getMessage(), [
                'url' => $url,
            ]);
            $this->command?->error('Error in UsHolidaySeeder: '.$exception->getMessage());

            throw $exception;
        }
    }
}
