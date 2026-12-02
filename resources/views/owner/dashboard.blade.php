@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <h1>Dashboard</h1>
    @include('partials.cards', ['icons' => false])

    <div class="grid g-2-3">
        <section class="panel">
            <h2 class="icon-title"><span class="material-symbols-outlined">history</span>Recent Check-ins</h2>
            <table class="plain">
                <tr><th>Name</th><th>Type</th><th>Time</th><th>Method</th></tr>
                @forelse ($recent as $log)
                    <tr>
                        <td>{{ $log->person_name }}</td>
                        <td>{{ $log->plan_label }}</td>
                        <td>{{ $log->time_in->format('M j, g:i A') }}</td>
                        <td>{{ $log->method }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No check-ins yet.</td></tr>
                @endforelse
            </table>
            <p class="center"><a class="link" href="{{ route('checkins.index') }}">View All</a></p>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2 class="icon-title"><span class="material-symbols-outlined">bar_chart</span>Check-ins Overview</h2>
                <form>
                    <select name="range" onchange="this.form.submit()">
                        @foreach ($ranges as $key => $label)
                            <option value="{{ $key }}" @selected($range === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            @include('partials.axis-chart', [
                'data' => $chart,
                'yTitle' => 'Check-ins',
                'xTitle' => $range === 'this_year' ? 'Month' : (str_ends_with($range, 'month') ? 'Week' : 'Day'),
            ])
        </section>
    </div>

    <div class="grid g-3">
        <section class="panel">
            <h2 class="icon-title"><span class="material-symbols-outlined">emoji_events</span>Top Performing Days</h2>
            @forelse ($topDays as $day => $total)
                <div class="row"><span>{{ $loop->iteration }}. {{ \Illuminate\Support\Carbon::parse($day)->format('M j, Y') }}</span><b>{{ $total }}</b></div>
            @empty
                <div class="row">No check-ins yet.</div>
            @endforelse
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2 class="icon-title"><span class="material-symbols-outlined">pie_chart</span>Members by Type</h2>
                <small class="grey">{{ $members }} {{ Str::plural('member', $members) }}</small>
            </div>

            <div class="pie-layout">
                @if ($members)
                    <svg class="pie" viewBox="0 0 200 200" role="img" aria-label="Members by type">
                        @foreach ($byPlan as $plan => $slice)
                            @if ($slice['path'])
                                <path d="{{ $slice['path'] }}" fill="{{ $slice['colour'] }}">
                                    <title>{{ $plan }}: {{ $slice['count'] }} {{ Str::plural('member', $slice['count']) }} ({{ $slice['percent'] }}%)</title>
                                </path>
                            @endif
                        @endforeach
                        @foreach ($byPlan as $slice)
                            @if ($slice['label'])
                                <text x="{{ $slice['label'][0] }}" y="{{ $slice['label'][1] }}">{{ $slice['percent'] }}%</text>
                            @endif
                        @endforeach
                    </svg>
                @else
                    <p class="pie-empty">No members yet.</p>
                @endif

                {{-- Counts only: the shares are printed on the pie. --}}
                <ul class="pie-legend">
                    @foreach ($byPlan as $plan => $slice)
                        <li><i style="background:{{ $slice['colour'] }}"></i><span>{{ $plan }}</span><b>{{ $slice['count'] }}</b></li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="panel">
            <h2 class="icon-title"><span class="material-symbols-outlined">monitor_heart</span>System Status</h2>
            @foreach ($systems as [$system, $state, $tone])
                <div class="row"><span>{{ $system }}</span><b class="{{ $tone }}">{{ $state }}</b></div>
            @endforeach
        </section>
    </div>
@endsection