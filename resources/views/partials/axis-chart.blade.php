{{-- A bar or line chart with a y-axis (rounded ticks and gridlines) and an
     x-axis (one label per point), each with its title.
     Needs: $data (label => value), $yTitle, $xTitle.
     Optional: $type ('bar' or 'line'), $money (₱ values), $top (a label to
     highlight), $tip (fn (label, value) => tooltip text). --}}
@php
    $type = $type ?? 'bar';
    $money = $money ?? false;
    $top = $top ?? null;
    $scale = \App\Support\ChartScale::for((float) $data->max());
    $height = fn ($value) => round($value / $scale['max'] * 100, 2);
    $value = fn ($v) => $money ? '₱'.number_format($v) : number_format($v);
    $tip = $tip ?? fn ($label, $v) => "{$label}: {$value($v)}";
    $count = max($data->count(), 1);
    $ticks = collect($scale['ticks'])->mapWithKeys(fn ($tick) => [(string) $tick => \App\Support\ChartScale::label($tick, $money, $scale['max'])]);
    $tickWidth = max(3, $ticks->max(fn ($label) => mb_strlen($label)));
@endphp

<div @class(['axis-chart', 'axis-chart--'.$type])>
    <div class="axis-y-title"><span>{{ $yTitle }}</span></div>

    {{-- Wide enough for its longest tick, so none is cut off. --}}
    <div class="axis-y" aria-hidden="true" style="min-width:{{ $tickWidth }}ch">
        @foreach ($ticks as $tick => $label)
            <span style="bottom:{{ $height($tick) }}%">{{ $label }}</span>
        @endforeach
    </div>

    <div class="axis-plot">
        @foreach ($scale['ticks'] as $tick)
            <i class="axis-grid" style="bottom:{{ $height($tick) }}%"></i>
        @endforeach

        @if ($type === 'line')
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <polyline points="{{ $data->values()->map(fn ($v, $i) => round(($i + .5) / $count * 100, 2).','.(100 - $height($v)))->implode(' ') }}"/>
            </svg>
            @foreach ($data->values() as $i => $v)
                <span class="axis-dot" style="left:{{ round(($i + .5) / $count * 100, 2) }}%;bottom:{{ $height($v) }}%"
                      title="{{ $tip($data->keys()[$i], $v) }}"><small>{{ $value($v) }}</small></span>
            @endforeach
        @else
            <div class="axis-bars">
                @foreach ($data as $label => $v)
                    <div @class(['top' => $label === $top, 'is-zero' => $v <= 0]) title="{{ $tip($label, $v) }}">
                        <small>{{ $value($v) }}</small>
                        <i style="height:{{ $height($v) }}%"></i>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="axis-x">
        @foreach ($data->keys() as $label)
            <span @class(['top' => $label === $top])>{{ $label }}</span>
        @endforeach
    </div>

    <div class="axis-x-title">{{ $xTitle }}</div>
</div>
