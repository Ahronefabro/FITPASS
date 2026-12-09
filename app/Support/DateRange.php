<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The date range behind a dashboard's Check-ins Overview: one of the quick
 * presets (This Week, Last Month, …) or a custom From–To picked on the calendar.
 * It also decides how the chart groups its days: one bar per day for short
 * ranges, per week for a month or so, per month for anything longer.
 */
final class DateRange
{
    public const PRESETS = [
        'this_week' => 'This Week',
        'last_week' => 'Last Week',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'this_year' => 'This Year',
    ];

    // A custom range longer than this is cut to its last two years.
    private const MAX_DAYS = 731;

    private function __construct(
        public readonly string $key,
        public readonly Carbon $start,
        public readonly Carbon $end,
    ) {}

    /** The presets a portal offers, key => label. */
    public static function presets(bool $withYear = true): array
    {
        return $withYear ? self::PRESETS : array_diff_key(self::PRESETS, ['this_year' => true]);
    }

    /**
     * The range asked for in the query string: ?range=<preset> or
     * ?from=YYYY-MM-DD&to=YYYY-MM-DD. Null when there is none, or it is not valid.
     */
    public static function fromQuery(Request $request, array $presets): ?self
    {
        $key = $request->query('range');
        if (is_string($key) && isset($presets[$key])) {
            return self::preset($key);
        }

        return self::custom($request->query('from'), $request->query('to'));
    }

    public static function preset(string $key): self
    {
        $yearly = $key === 'this_year';
        $monthly = str_ends_with($key, 'month');
        $start = $yearly ? now()->startOfYear() : ($monthly ? now()->startOfMonth() : now()->startOfWeek());
        if (str_starts_with($key, 'last')) {
            $start = $monthly ? $start->subMonth() : $start->subWeek();
        }
        $end = $yearly ? $start->copy()->endOfYear() : ($monthly ? $start->copy()->endOfMonth() : $start->copy()->endOfWeek());

        return new self($key, $start, $end);
    }

    /** A From–To range; the two are swapped if picked the wrong way round. */
    public static function custom(mixed $from, mixed $to): ?self
    {
        $start = self::date($from);
        $end = self::date($to);
        if ($start === null || $end === null) {
            return null;
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }
        if ((int) round($start->diffInDays($end)) >= self::MAX_DAYS) {
            $start = $end->copy()->subDays(self::MAX_DAYS - 1);
        }

        return new self('custom', $start->startOfDay(), $end->endOfDay());
    }

    /** Kept in the session as an array, so the Analytics page can show the same range. */
    public function toSession(): array
    {
        return ['key' => $this->key, 'from' => $this->start->toDateString(), 'to' => $this->end->toDateString()];
    }

    public static function fromSession(mixed $value, array $presets): ?self
    {
        // Sessions from before custom ranges held just the preset key.
        if (is_string($value)) {
            return isset($presets[$value]) ? self::preset($value) : null;
        }
        if (! is_array($value)) {
            return null;
        }

        $key = $value['key'] ?? null;

        // Presets are worked out again, so This Week moves on with the calendar.
        return isset($presets[$key]) ? self::preset($key) : self::custom($value['from'] ?? null, $value['to'] ?? null);
    }

    public function isCustom(): bool
    {
        return $this->key === 'custom';
    }

    public function isPast(): bool
    {
        return $this->end->lt(today());
    }

    /** "This Month", or the dates of a custom range: "Dec 1 – Dec 9". */
    public function label(): string
    {
        return self::PRESETS[$this->key] ?? $this->dates();
    }

    /** The dates covered, with the year only when it is not this year. */
    public function dates(): string
    {
        $thisYear = $this->start->isCurrentYear() && $this->end->isCurrentYear();
        $format = $thisYear ? 'M j' : 'M j, Y';

        return $this->start->isSameDay($this->end)
            ? $this->start->format($format)
            : $this->start->format($format).' – '.$this->end->format($format);
    }

    /** What one bar or point of the chart stands for: 'day', 'week' or 'month'. */
    public function unit(): string
    {
        if (! $this->isCustom()) {
            return match (true) {
                $this->key === 'this_year' => 'month',
                str_ends_with($this->key, 'month') => 'week',
                default => 'day',
            };
        }

        $days = $this->days();

        return $days <= 14 ? 'day' : ($days <= 92 ? 'week' : 'month');
    }

    // Days covered, counting both ends.
    public function days(): int
    {
        return (int) round($this->start->copy()->startOfDay()->diffInDays($this->end->copy()->startOfDay())) + 1;
    }

    public function axisTitle(): string
    {
        return ucfirst($this->unit());
    }

    /** The chart label a day falls under. */
    public function bucket(CarbonInterface $day): string
    {
        return match ($this->unit()) {
            'day' => $day->format('M j'),
            // Presets keep their Week 1…Week 5 of the month; a custom range
            // counts 7-day blocks from its first day, labelled by that day.
            'week' => $this->isCustom()
                ? $this->start->copy()->addDays(intdiv((int) round($this->start->diffInDays($day->copy()->startOfDay())), 7) * 7)->format('M j')
                : 'Week '.(intdiv($day->day - 1, 7) + 1),
            'month' => $this->isCustom() && ! ($this->start->isSameYear($this->end))
                ? $day->format('M Y')
                : $day->format('M'),
        };
    }

    private static function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        // createFromFormat rolls Feb 30 over into March; refuse it instead.
        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
