<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The owner's Reports page: revenue and sales for a chosen period, read from
 * the payments the front desk records, with a CSV of the same list.
 */
class ReportController extends Controller
{
    public const PERIODS = [
        'today' => 'Today',
        'week' => 'This week',
        'month' => 'This month',
        'last_month' => 'Last month',
        'year' => 'This year',
        'all' => 'All time',
    ];

    public function index(Request $request)
    {
        $period = $this->period($request);
        $payments = $this->payments($period);

        // One query for the totals by source and by method. A walk-in is its
        // own source; a membership counts under the member's plan, or Other
        // when the member was since deleted.
        $rows = (clone $payments)
            ->leftJoin('members', 'members.id', '=', 'payments.member_id')
            ->selectRaw("CASE WHEN payments.kind = 'Walk-in' THEN 'Walk-in' ELSE COALESCE(members.plan, 'Other') END as source, payments.method, COUNT(*) as count, SUM(payments.amount) as total")
            ->groupBy('source', 'payments.method')
            ->get();

        $total = (float) $rows->sum('total');
        $walkIn = (float) $rows->where('source', 'Walk-in')->sum('total');

        $share = fn ($group) => $group->map(fn ($items, $name) => [
            'name' => $name,
            'count' => (int) $items->sum('count'),
            'total' => (float) $items->sum('total'),
            'percent' => $total ? round($items->sum('total') / $total * 100) : 0,
        ])->sortByDesc('total')->values();

        return view('owner.reports', [
            'period' => $period,
            'periods' => self::PERIODS,
            'range' => $this->rangeLabel($period),
            'cards' => [
                ['Total Sales', '₱'.number_format($total, 2), self::PERIODS[$period]],
                ['Payments', number_format($rows->sum('count')), 'Recorded at the front desk'],
                ['Memberships', '₱'.number_format($total - $walkIn, 2), $rows->where('source', '!=', 'Walk-in')->sum('count').' monthly payments'],
                ['Walk-ins', '₱'.number_format($walkIn, 2), $rows->where('source', 'Walk-in')->sum('count').' walk-in fees'],
            ],
            'bySource' => $share($rows->groupBy('source')),
            'byMethod' => $share($rows->groupBy('method')),
            'list' => (clone $payments)->with('member')->latest('paid_on')->latest('id')->paginate(10)->withQueryString(),
        ]);
    }

    /** The same payments as the CSV, as JSON, for the preview dialog. */
    public function preview(Request $request)
    {
        $period = $this->period($request);
        $payments = $this->payments($period);

        $total = (clone $payments)->count();

        $rows = (clone $payments)->with('member')->latest('paid_on')->latest('id')->limit(200)->get()
            ->map(fn ($payment) => [
                $payment->paid_on->format('M j, Y'),
                $payment->member?->name ?? $payment->name,
                $payment->kind,
                $payment->kind === 'Walk-in' ? 'Walk-in' : ($payment->member?->plan ?? 'Other'),
                $payment->method,
                '₱'.number_format((float) $payment->amount, 2),
            ])->values();

        return response()->json([
            'columns' => ['Date', 'Name', 'Type', 'Plan', 'Method', 'Amount'],
            'rows' => $rows,
            'total' => $total,
        ]);
    }

    /** The payments of the chosen period as a spreadsheet. */
    public function export(Request $request)
    {
        $period = $this->period($request);
        $payments = $this->payments($period)->with('member')->oldest('paid_on')->oldest('id')->get();

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Name', 'Type', 'Plan', 'Method', 'Amount'], ',', '"', '\\');

            foreach ($payments as $payment) {
                fputcsv($out, [
                    $payment->paid_on->toDateString(),
                    $payment->member?->name ?? $payment->name,
                    $payment->kind,
                    $payment->kind === 'Walk-in' ? 'Walk-in' : ($payment->member?->plan ?? 'Other'),
                    $payment->method,
                    number_format((float) $payment->amount, 2, '.', ''),
                ], ',', '"', '\\');
            }

            fclose($out);
        }, "sales-{$period}-".today()->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    private function period(Request $request): string
    {
        $period = $request->query('period');

        return array_key_exists($period, self::PERIODS) ? $period : 'month';
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function window(string $period): array
    {
        return match ($period) {
            'today' => [today(), today()],
            'week' => [today()->startOfWeek(), today()],
            'last_month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
            'year' => [today()->startOfYear(), today()],
            'all' => [null, null],
            default => [today()->startOfMonth(), today()],
        };
    }

    private function payments(string $period): Builder
    {
        [$from, $to] = $this->window($period);

        return Payment::query()
            ->when($from, fn ($q) => $q->whereDate('payments.paid_on', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payments.paid_on', '<=', $to));
    }

    private function rangeLabel(string $period): string
    {
        [$from, $to] = $this->window($period);

        if (! $from) {
            return 'Every payment on record';
        }

        return $from->isSameDay($to)
            ? $from->format('F j, Y')
            : $from->format('M j').' – '.$to->format('M j, Y');
    }
}