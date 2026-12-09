<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Member;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        [$start, $end] = $this->window($request);

        // Group by day for up to a month, by week up to ~4 months, otherwise by month.
        $span = (int) $start->diffInDays($end->copy()->startOfDay()) + 1;
        $bucket = match (true) {
            $span <= 31 => fn ($day) => $day->format('Y-m-d'),
            $span <= 120 => fn ($day) => $day->copy()->startOfWeek()->format('Y-m-d'),
            default => fn ($day) => $day->format('Y-m'),
        };

        $days = collect(CarbonPeriod::create($start, $end)->toArray());

        $ins = $this->series($days, $bucket, $this->dailyCounts('time_in', $start, $end));
        $outs = $this->series($days, $bucket, $this->dailyCounts('time_out', $start, $end));
        $peak = max($ins->max(), $outs->max(), 1);

        // X-axis labels: the day number on top, with the month underneath
        // only where it starts or changes (for year-long ranges: month, then year).
        $prev = null;
        $labels = $ins->keys()->map(function ($key) use ($span, &$prev) {
            if ($span > 120) {
                $date = Carbon::createFromFormat('!Y-m', $key);
                [$main, $sub, $group] = [$date->format('M'), $date->format('Y'), $date->format('Y')];
            } else {
                $date = Carbon::createFromFormat('!Y-m-d', $key);
                [$main, $sub, $group] = [$date->format('j'), $date->format('M'), $date->format('Y-m')];
            }

            $showSub = $group !== $prev;
            $prev = $group;

            return [$main, $showSub ? $sub : ''];
        });

        $inToday = CheckIn::whereDate('time_in', today())->count();
        $inBefore = CheckIn::whereDate('time_in', today()->subDay())->count();
        $outToday = CheckIn::whereDate('time_out', today())->count();
        $outBefore = CheckIn::whereDate('time_out', today()->subDay())->count();

        $log = CheckIn::logFor(today());

        return view('staff.dashboard', [
            'cards' => [
                ['Check-ins Today', $inToday, $this->change($inToday, $inBefore), $inToday < $inBefore],
                ['Check-outs Today', $outToday, $this->change($outToday, $outBefore), $outToday < $outBefore],
                ['Active Members', Member::active()->count(), Member::expiringSoon()->count().' expiring soon'],
            ],
            'recent' => $log->take(5),
            'from' => $start,
            'to' => $end,
            'labels' => $labels,
            'inPoints' => $this->points($ins, $peak),
            'outPoints' => $this->points($outs, $peak),
            'peak' => $peak,
            'totals' => [
                'Total Check-Ins' => $log->where('action', 'Check In')->count(),
                'Total Check-Outs' => $log->where('action', 'Check Out')->count(),
                'Manual Entries' => $log->where('method', 'Manual')->count(),
                'Active Members' => Member::active()->count(),
            ],
        ]);
    }

    /** The from/to dates from the calendar, defaulting to this week. Capped at one year. */
    private function window(Request $request): array
    {
        $parse = function (?string $value) {
            try {
                return $value ? Carbon::createFromFormat('!Y-m-d', $value) : null;
            } catch (\Throwable) {
                return null;
            }
        };

        $start = $parse($request->query('from'));
        $end = $parse($request->query('to'));

        if (! $start || ! $end) {
            $start = now()->startOfWeek();
            $end = now()->endOfWeek();
        }

        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        if ($start->diffInDays($end) > 364) {
            $start = $end->copy()->subDays(364);
        }

        return [$start, $end->copy()->endOfDay()];
    }

    /** Check-ins or check-outs per calendar day, keyed by date. */
    private function dailyCounts(string $column, $from, $to): Collection
    {
        abort_unless(in_array($column, ['time_in', 'time_out'], true), 500);

        return CheckIn::whereBetween($column, [$from, $to])
            ->selectRaw("DATE({$column}) as day, COUNT(*) as total")
            ->groupBy('day')->pluck('total', 'day');
    }

    /** Roll the daily counts up into the buckets the chart draws. */
    private function series(Collection $days, callable $label, Collection $counts): Collection
    {
        return $days->groupBy($label)
            ->map(fn ($bucket) => $bucket->sum(fn ($day) => $counts[$day->toDateString()] ?? 0));
    }

    /** A polyline across a 100x100 box, so the chart stretches to any width. */
    private function points(Collection $series, int $peak): string
    {
        $values = $series->values();

        // A single bucket would draw nothing, so stretch it into a flat line.
        if ($values->count() === 1) {
            $y = round(100 - $values->first() / $peak * 100, 2);

            return "0,{$y} 100,{$y}";
        }

        $last = max($values->count() - 1, 1);

        return $values
            ->map(fn ($value, $i) => round($i / $last * 100, 2).','.round(100 - $value / $peak * 100, 2))
            ->implode(' ');
    }

    private function change(int $now, int $before): string
    {
        if (! $before) {
            return $now ? 'First records today' : 'Nothing logged yet';
        }

        $percent = round(($now - $before) / $before * 100);

        return ($percent >= 0 ? '↑ ' : '↓ ').abs($percent).'% vs yesterday';
    }
}