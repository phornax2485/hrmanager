<?php

namespace Tests\Unit;

use App\Models\Holiday;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HolidayTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_derives_year_from_date_when_creating_a_holiday(): void
    {
        $holiday = Holiday::query()->create([
            'date' => '2027-01-06',
            'name' => 'Epiphany',
            'is_movable' => true,
        ]);

        $this->assertSame(2027, $holiday->year);
    }

    public function test_it_updates_year_when_the_holiday_date_changes(): void
    {
        $holiday = Holiday::query()->create([
            'date' => '2026-12-31',
            'name' => 'New Year Eve',
            'is_movable' => false,
        ]);

        $holiday->update([
            'date' => '2027-01-01',
        ]);

        $this->assertSame(2027, $holiday->fresh()->year);
    }
}
