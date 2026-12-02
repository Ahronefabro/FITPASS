@extends('layouts.app')
@section('title', 'Analytics')

@section('content')
    <h1>Analytics</h1>
    @include('partials.cards')
    <div class="grid g-3-2">
        <section class="panel">
            <h2 class="icon-title"><span class="material-symbols-outlined">how_to_reg</span>Check-ins: Last 7 Days</h2>
            @include('partials.axis-chart', ['data' => $week, 'yTitle' => 'Check-ins', 'xTitle' => 'Day'])
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2 class="icon-title"><span class="material-symbols-outlined">donut_large</span>Revenue by Plan</h2>
                <small>₱{{ number_format($revenueTotal) }} this month</small>
            </div>
            <div class="segments">
                @foreach ($revenue as $plan => $percent)
                    <i style="width:{{ $percent }}%;background:{{ $colours[$plan] }}"></i>
                @endforeach
            </div>
            @foreach ($revenue as $plan => $percent)
                <div class="legend"><i style="background:{{ $colours[$plan] }}"></i>{{ $plan }}<b>{{ $percent }}%</b></div>
            @endforeach
        </section>
    </div>

    @include('partials.revenue-by-month')

    <div class="grid g-3-2">
        <section class="panel">
            <h2 class="icon-title"><span class="material-symbols-outlined">schedule</span>Peak Hours <small>last 30 days</small></h2>
            @forelse ($peak as $row)
                <div class="row">
                    <span class="time">{{ $row['time'] }}</span>
                    <span class="meter"><i @class(['peak' => $row['label'] === 'Peak']) style="width:{{ $row['level'] * 100 }}%"></i></span>
                    <span class="tag">{{ $row['label'] }}</span>
                </div>
            @empty
                <div class="row">No check-ins in the last 30 days.</div>
            @endforelse
        </section>

        <section class="panel">
            <h2 class="icon-title"><span class="material-symbols-outlined">trending_up</span>Member Growth (6 Months)</h2>
            @include('partials.axis-chart', [
                'data' => $growth,
                'type' => 'line',
                'yTitle' => 'Members',
                'xTitle' => 'Month',
                'tip' => fn ($month, $count) => "End of {$month}: {$count} ".Str::plural('member', $count),
            ])
        </section>
    </div>
@endsection