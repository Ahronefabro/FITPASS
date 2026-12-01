@extends('layouts.app')
@section('title', 'Reports')

@section('content')
    <h1>Reports</h1>

    <section class="panel alt">
        <div class="toolbar">
            @foreach ($periods as $key => $label)
                <a href="{{ route('reports', ['period' => $key]) }}" @class(['chip', 'active' => $period === $key])>{{ $label }}</a>
            @endforeach
            <span class="spacer"></span>
            <small class="grey">{{ $range }}</small>
        </div>
    </section>

    @include('partials.cards')

    <div class="grid g-2">
        @foreach (['Sales by Plan' => $bySource, 'Sales by Payment Method' => $byMethod] as $title => $rows)
            <section class="panel">
                <h2>{{ $title }}</h2>
                @forelse ($rows as $row)
                    <div class="row">
                        <span class="time">{{ $row['name'] }} <small class="grey">· {{ $row['count'] }}</small></span>
                        <span class="meter"><i style="width:{{ $row['percent'] }}%"></i></span>
                        <span class="tag report-amount">₱{{ number_format($row['total']) }}</span>
                    </div>
                @empty
                    <p class="grey">No payments in this period.</p>
                @endforelse
            </section>
        @endforeach
    </div>

    <section class="panel alt">
        <div class="panel-head">
            <h2>Payments</h2>
            <a class="btn" href="{{ route('reports.export', ['period' => $period]) }}">Download Sales CSV</a>
        </div>

        <div class="table-wrap">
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
                    <tr><td colspan="6">No payments in this period.</td></tr>
                @endforelse
            </table>
        </div>

        @include('partials.pager', ['paginator' => $list])
    </section>

    <section class="panel alt">
        <h2>Attendance Reports</h2>
        <div class="log"><span>Today's check-in log</span><a class="btn" href="{{ route('checkins.export') }}">Download CSV</a></div>
        <div class="log"><span>All check-ins</span><a class="btn" href="{{ route('checkins.export', ['all' => 1]) }}">Download CSV</a></div>
    </section>

    <style>
        .report-amount { width: 90px; color: #fff; font-weight: 700; }
    </style>
@endsection
