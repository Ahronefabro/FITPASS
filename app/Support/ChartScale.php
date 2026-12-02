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
}
