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
}
