<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Member;
use App\Support\DateRange;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // A preset or a From–To picked on the date picker, default This Week.
        // Short ranges plot days, a month or so weeks, longer ones months.
        $presets = DateRange::presets(withYear: false);
        $range = DateRange::fromQuery($request, $presets) ?? DateRange::preset('this_week');
        $start = $range->start;
        $end = $range->end;

        $days = collect(CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay())->toArray());
        $label = fn ($day) => $range->bucket($day);

        $ins = $this->series($days, $label, $this->dailyCounts('time_in', $start, $end));
        $outs = $this->series($days, $label, $this->dailyCounts('time_out', $start, $end));
        $peak = (int) max($ins->max() ?? 0, $outs->max() ?? 0);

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
            'range' => $range,
            // Check-ins and check-outs per day / week / month, drawn as paired bars.
            'ins' => $ins,
            'outs' => $outs,
            'peak' => $peak,
            'totals' => [
                'Total Check-Ins' => $log->where('action', 'Check In')->count(),
                'Total Check-Outs' => $log->where('action', 'Check Out')->count(),
                'Manual Entries' => $log->where('method', 'Manual')->count(),
                'Active Members' => Member::active()->count(),
            ],
        ]);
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

    private function change(int $now, int $before): string
    {
        if (! $before) {
            return $now ? 'First records today' : 'Nothing logged yet';
        }

        $percent = round(($now - $before) / $before * 100);

        return ($percent >= 0 ? '↑ ' : '↓ ').abs($percent).'% vs yesterday';
    }
}
