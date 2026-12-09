<?php

namespace Tests\Feature;

use App\Support\DateRange;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DateRangeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-09 15:00'); // a Wednesday
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_presets_cover_the_same_dates_as_before(): void
    {
        $week = DateRange::preset('this_week');
        $this->assertSame('2026-12-07', $week->start->toDateString());
        $this->assertSame('2026-12-13', $week->end->toDateString());
        $this->assertSame('day', $week->unit());

        $lastMonth = DateRange::preset('last_month');
        $this->assertSame('2026-11-01', $lastMonth->start->toDateString());
        $this->assertSame('2026-11-30', $lastMonth->end->toDateString());
        $this->assertSame('Week 5', $lastMonth->bucket(Carbon::parse('2026-11-30')));

        $this->assertSame('month', DateRange::preset('this_year')->unit());
        $this->assertSame('This Year', DateRange::preset('this_year')->label());
    }

    public function test_a_custom_range_picks_its_chart_unit_from_its_length(): void
    {
        $short = DateRange::custom('2026-12-01', '2026-12-09');
        $this->assertSame(9, $short->days());
        $this->assertSame('day', $short->unit());
        $this->assertSame('Dec 1 – Dec 9', $short->label());

        // Weeks are 7-day blocks counted from the first day, named by that day.
        $medium = DateRange::custom('2026-10-15', '2026-12-09');
        $this->assertSame('week', $medium->unit());
        $this->assertSame('Oct 15', $medium->bucket(Carbon::parse('2026-10-21')));
        $this->assertSame('Oct 22', $medium->bucket(Carbon::parse('2026-10-22')));

        $long = DateRange::custom('2025-11-01', '2026-12-09');
        $this->assertSame('month', $long->unit());
        $this->assertSame('Nov 2025', $long->bucket(Carbon::parse('2025-11-20')));
        $this->assertSame('Nov 1, 2025 – Dec 9, 2026', $long->label());
    }

    public function test_a_custom_range_is_cleaned_up_or_refused(): void
    {
        // Picked the wrong way round: swapped.
        $swapped = DateRange::custom('2026-12-09', '2026-12-01');
        $this->assertSame('2026-12-01', $swapped->start->toDateString());

        // One day is a range too.
        $this->assertSame('Dec 9', DateRange::custom('2026-12-09', '2026-12-09')->label());

        // Impossible or malformed dates are refused.
        $this->assertNull(DateRange::custom('2026-02-30', '2026-03-01'));
        $this->assertNull(DateRange::custom('yesterday', '2026-03-01'));
        $this->assertNull(DateRange::custom(null, '2026-03-01'));

        // Very long ranges keep their last two years.
        $this->assertSame(731, DateRange::custom('2010-01-01', '2026-12-09')->days());
    }

    public function test_the_session_holds_presets_and_custom_ranges(): void
    {
        $presets = DateRange::presets();

        $this->assertSame('last_week', DateRange::fromSession('last_week', $presets)->key); // older sessions
        $this->assertSame('this_month', DateRange::fromSession(DateRange::preset('this_month')->toSession(), $presets)->key);

        $custom = DateRange::fromSession(DateRange::custom('2026-11-03', '2026-11-20')->toSession(), $presets);
        $this->assertTrue($custom->isCustom());
        $this->assertSame('2026-11-20', $custom->end->toDateString());

        $this->assertNull(DateRange::fromSession(['key' => 'nope'], $presets));
        $this->assertArrayNotHasKey('this_year', DateRange::presets(withYear: false));
    }
}
