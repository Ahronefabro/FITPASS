<?php

namespace Tests\Unit;

use App\Support\ChartScale;
use PHPUnit\Framework\TestCase;

class ChartScaleTest extends TestCase
{
    public function test_the_axis_tops_out_at_a_round_number_above_the_highest_value(): void
    {
        $this->assertEquals([0, 1, 2, 3, 4], ChartScale::for(0)['ticks']);
        $this->assertEquals([0, 1, 2, 3, 4], ChartScale::for(1)['ticks']);
        $this->assertEquals([0, 2, 4, 6, 8], ChartScale::for(7)['ticks']);
        $this->assertEquals([0, 200, 400, 600, 800, 1000], ChartScale::for(800)['ticks']); // headroom over the top bar
        $this->assertEquals([0, 200, 400, 600, 800], ChartScale::for(700)['ticks']);
        $this->assertEquals([0, 1000, 2000, 3000], ChartScale::for(2600)['ticks']);
    }

    public function test_money_ticks_are_short(): void
    {
        $this->assertSame('₱0', ChartScale::label(0, true));
        $this->assertSame('₱800', ChartScale::label(800, true));
        $this->assertSame('₱1,500', ChartScale::label(1500, true));
        $this->assertSame('₱12.5k', ChartScale::label(12500, true));
        // One axis, one format: ₱5,000 is ₱5k on an axis that reaches ₱15k.
        $this->assertSame('₱5k', ChartScale::label(5000, true, 15000));
        $this->assertSame('₱5,000', ChartScale::label(5000, true, 6000));
        $this->assertSame('₱10k', ChartScale::label(10000, true));
        $this->assertSame('1,200', ChartScale::label(1200));
    }

    public function test_the_smooth_line_passes_through_each_point_and_stays_in_the_box(): void
    {
        // A busy day, then two days with nothing: the curve must not dip below zero (y 100).
        $path = ChartScale::smoothPath([[10, 20], [30, 100], [50, 100], [70, 40]]);

        $this->assertStringStartsWith('M 10 20', $path);
        $this->assertStringEndsWith('70 40', $path);
        $this->assertSame(3, substr_count($path, ' C '));

        preg_match_all('/-?\d+(?:\.\d+)?/', $path, $numbers);
        $ys = array_filter($numbers[0], fn ($n, $i) => $i % 2 === 1, ARRAY_FILTER_USE_BOTH);
        $this->assertLessThanOrEqual(100, max($ys));
        $this->assertGreaterThanOrEqual(0, min($ys));

        // The flat stretch between the two zero days stays flat.
        $this->assertStringContainsString('C 36.67 100, 43.33 100, 50 100', $path);

        $this->assertSame('M 0 60 L 100 60', ChartScale::smoothPath([[50, 60]]));
        $this->assertSame('', ChartScale::smoothPath([]));
    }
}
