@extends('staff.layout')
@section('title', 'Dashboard')

@section('content')
    <h1>Dashboard</h1>
    @include('partials.cards')

    <div class="grid g-2-3">
        <section class="panel">
            <h2 class="icon-title"><span class="material-symbols-outlined">history</span>Recent Check-ins</h2>
            <table class="plain">
                <tr><th>Name</th><th>Type</th><th>Time</th><th>Method</th></tr>
                @forelse ($recent as $event)
                    <tr>
                        <td>{{ $event['row']->person_name }}</td>
                        <td>{{ $event['row']->plan_label }}</td>
                        <td>{{ $event['at']->format('g:i A') }}</td>
                        <td>{{ $event['method'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="center grey">No recent check-ins</td></tr>
                @endforelse
            </table>
            <p class="center"><a class="link" href="{{ route('staff.checkins') }}">View All</a></p>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2 class="icon-title"><span class="material-symbols-outlined">bar_chart</span>Check-ins Overview</h2>
                @include('partials.range-picker', ['action' => route('staff.dashboard')])
            </div>

            @include('partials.axis-chart', [
                'type' => 'area',
                'data' => $ins,
                'pair' => $outs,
                'names' => ['Check-ins', 'Check-outs'],
                'yTitle' => 'Visits',
                'xTitle' => $range->axisTitle(),
            ])
            <div class="chart-key">
                <span><i></i>Check-ins</span>
                <span><i class="alt dashed"></i>Check-outs</span>
                <small>Peak {{ $peak }}</small>
            </div>
        </section>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2 class="icon-title"><span class="material-symbols-outlined">receipt_long</span>Today's Logs</h2>
            <a class="link" href="{{ route('staff.checkins') }}">View All</a>
        </div>
        @foreach ($totals as $title => $value)
            <div class="row"><span>{{ $title }}</span><b>{{ $value }}</b></div>
        @endforeach
    </section>
@endsection