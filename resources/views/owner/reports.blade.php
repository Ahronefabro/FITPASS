@extends('layouts.app')
@section('title', 'Reports')

@section('content')
    <h1>Reports</h1>

    <section class="panel alt report-period">
        <div class="toolbar">
            @foreach ($periods as $key => $label)
                <a href="{{ route('reports', ['period' => $key]) }}" @class(['chip', 'active' => $period === $key])>{{ $label }}</a>
            @endforeach
        </div>
        <span class="report-range">
            <span class="material-symbols-outlined">calendar_month</span>{{ $range }}
        </span>
    </section>

    @include('partials.cards')

    <div class="grid g-2">
        @foreach (['Sales by Plan' => ['sell', $bySource], 'Sales by Payment Method' => ['account_balance_wallet', $byMethod]] as $title => [$icon, $rows])
            <section class="panel">
                <h2 class="report-title"><span class="material-symbols-outlined">{{ $icon }}</span>{{ $title }}</h2>
                @forelse ($rows as $row)
                    <div class="report-row">
                        <div class="report-row-head">
                            <span>{{ $row['name'] }} <small>{{ $row['count'] }} {{ Str::plural('payment', $row['count']) }}</small></span>
                            <b>₱{{ number_format($row['total'], 2) }}</b>
                        </div>
                        <div class="report-bar"><i style="width:{{ max($row['percent'], 2) }}%"></i><small>{{ $row['percent'] }}%</small></div>
                    </div>
                @empty
                    <div class="report-empty">
                        <span class="material-symbols-outlined">receipt_long</span>
                        No payments in this period.
                    </div>
                @endforelse
            </section>
        @endforeach
    </div>

    <section class="panel alt">
        <div class="panel-head">
            <h2 class="report-title"><span class="material-symbols-outlined">payments</span>Payments</h2>
            <a class="btn" href="{{ route('reports.export', ['period' => $period]) }}">
                <span class="material-symbols-outlined">download</span>Download Sales CSV
            </a>
        </div>

        <div class="table-wrap report-table">
            <table>
                <tr><th>Date</th><th>Name</th><th>Type</th><th>Plan</th><th>Method</th><th>Amount</th></tr>
                @forelse ($list as $payment)
                    <tr>
                        <td>{{ $payment->paid_on->format('M j, Y') }}</td>
                        <td>{{ $payment->member?->name ?? $payment->name }}</td>
                        <td><span @class(['badge', $payment->kind === 'Walk-in' ? 'blue' : 'green'])>{{ $payment->kind }}</span></td>
                        <td>{{ $payment->kind === 'Walk-in' ? 'Walk-in' : ($payment->member?->plan ?? 'Other') }}</td>
                        <td>{{ $payment->method }}</td>
                        <td><b>₱{{ number_format((float) $payment->amount, 2) }}</b></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="report-empty">
                        <span class="material-symbols-outlined">receipt_long</span>
                        No payments in this period.
                    </td></tr>
                @endforelse
            </table>
        </div>

        @include('partials.pager', ['paginator' => $list])
    </section>

    <section class="panel alt">
        <h2 class="report-title"><span class="material-symbols-outlined">how_to_reg</span>Attendance Reports</h2>
        <div class="log">
            <span>Today's check-in log</span>
            <a class="btn" href="{{ route('checkins.export') }}"><span class="material-symbols-outlined">download</span>Download CSV</a>
        </div>
        <div class="log">
            <span>All check-ins</span>
            <a class="btn" href="{{ route('checkins.export', ['all' => 1]) }}"><span class="material-symbols-outlined">download</span>Download CSV</a>
        </div>
    </section>

    <style>
        .report-period { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px; padding: 14px 20px; }
        .report-period .toolbar { margin: 0; }
        .report-range { display: inline-flex; align-items: center; gap: 6px; color: var(--grey); font-size: 13px; }
        .report-range .material-symbols-outlined { font-size: 18px; }

        .report-title { display: flex; align-items: center; gap: 8px; }
        .report-title .material-symbols-outlined { color: var(--green); font-size: 20px; }
        section.panel > .report-title { margin-bottom: 16px; }

        .report-row + .report-row { margin-top: 14px; }
        .report-row-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 6px; font-size: 14px; }
        .report-row-head small { display: inline; margin-left: 6px; color: var(--grey); font-size: 12px; }
        .report-row-head b { color: #fff; }
        .report-bar { display: flex; align-items: center; gap: 10px; }
        .report-bar i { display: block; height: 8px; border-radius: 4px; background: var(--green); }
        .report-bar small { color: var(--grey); font-size: 12px; }

        .report-empty { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 18px 0 6px; color: var(--grey); font-size: 13px; text-align: center; }
        td.report-empty { display: table-cell; padding: 28px 0; }
        td.report-empty .material-symbols-outlined { display: block; margin: 0 auto 6px; }
        .report-empty .material-symbols-outlined { font-size: 32px; opacity: .5; }

        .report-table th:last-child, .report-table td:last-child:not(.report-empty) { text-align: right; }
        .report-table td.report-empty { text-align: center; }

        .btn .material-symbols-outlined { font-size: 18px; vertical-align: -4px; margin-right: 6px; }
    </style>
@endsection
