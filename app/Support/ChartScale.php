<?php

namespace App\Support;

/**
 * A y-axis for the owner charts: a round top value just above the highest
 * point, and the ticks from 0 up to it (about four steps of 1, 2 or 5 × 10ⁿ).
 */
final class ChartScale
{
    /** @return array{max: float, ticks: list<float>} */
    public static function for(float $highest, int $steps = 4): array
    {
        if ($highest <= 0) {
            return ['max' => $steps, 'ticks' => range(0, $steps)];
        }

        $rough = $highest / $steps;
        $magnitude = 10 ** floor(log10($rough));
        $step = match (true) {
            $rough / $magnitude <= 1 => 1,
            $rough / $magnitude <= 2 => 2,
            $rough / $magnitude <= 5 => 5,
            default => 10,
        } * $magnitude;

        // Counts never need a step below 1, and small ones still get a few
        // ticks: 0 to 4 rather than just 0 and 1.
        if ($step <= 1) {
            $step = 1;
            $max = max($steps, (int) ceil($highest));
        } else {
            $max = $step * ceil($highest / $step);
        }

        // Room above the tallest bar for its value label: one more step when
        // it would otherwise reach the top line.
        if ($highest > $max * .9) {
            $max += $step;
        }

        return ['max' => $max, 'ticks' => range(0, $max, $step)];
    }

    /**
     * "1,200" for counts. Money in full ("₱5,000"), or, when [$top] (the
     * axis's highest tick) reaches ₱10,000, every tick in thousands ("₱5k",
     * "₱10k", "₱15k"), so one axis never mixes the two.
     */
    public static function label(float $value, bool $money = false, ?float $top = null): string
    {
        if (! $money) {
            return number_format($value);
        }

        $top ??= $value;

        return '₱'.match (true) {
            $value == 0 => '0',
            $top >= 1_000_000 => rtrim(rtrim(number_format($value / 1_000_000, 1), '0'), '.').'M',
            $top >= 10_000 => rtrim(rtrim(number_format($value / 1_000, 1), '0'), '.').'k',
            default => number_format($value),
        };
    }

    /**
     * An SVG path through [x, y] points (0–100 box, y downwards) as a smooth
     * curve. Control points are kept inside the box, so the curve never dips
     * below the baseline between two zero days or rises over the top.
     */
    public static function smoothPath(array $points): string
    {
        $points = array_values($points);
        $n = count($points);
        if ($n === 0) {
            return '';
        }
        if ($n === 1) {
            [$x, $y] = $points[0];

            return "M 0 {$y} L 100 {$y}";
        }

        $clamp = fn (float $y) => round(max(0, min(100, $y)), 2);
        $path = 'M '.$points[0][0].' '.$points[0][1];

        // Catmull-Rom through each point, written as cubic Béziers.
        for ($i = 0; $i < $n - 1; $i++) {
            [$x0, $y0] = $points[max($i - 1, 0)];
            [$x1, $y1] = $points[$i];
            [$x2, $y2] = $points[$i + 1];
            [$x3, $y3] = $points[min($i + 2, $n - 1)];

            $c1x = round($x1 + ($x2 - $x0) / 6, 2);
            $c1y = $clamp($y1 + ($y2 - $y0) / 6);
            $c2x = round($x2 - ($x3 - $x1) / 6, 2);
            $c2y = $clamp($y2 - ($y3 - $y1) / 6);

            $path .= " C {$c1x} {$c1y}, {$c2x} {$c2y}, {$x2} {$y2}";
        }

        return $path;
    }
}
