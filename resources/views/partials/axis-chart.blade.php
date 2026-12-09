{{-- A bar or line chart with a y-axis (rounded ticks and gridlines) and an
     x-axis (one label per point), each with its title.
     Needs: $data (label => value), $yTitle, $xTitle.
     Optional: $type ('bar', 'line' or 'area'), $money (₱ values), $top (a label to
     highlight), $tip (fn (label, value) => tooltip text).
     Two series: $pair (label => value, same labels as $data) is drawn as a grey bar
     beside each green one, or a dashed line on an area chart; $names = [first, second]. --}}
@php
    $type = $type ?? 'bar';
    $money = $money ?? false;
    $top = $top ?? null;
    $pair = $pair ?? null;
    $names = $names ?? ['', ''];
    $scale = \App\Support\ChartScale::for((float) max($data->max(), $pair?->max() ?? 0));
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
        @elseif ($type === 'area')
            {{-- Smooth lines: the first series filled underneath, the $pair one dashed. --}}
            @php
                $x = fn ($i) => round(($i + .5) / $count * 100, 2);
                $points = fn ($series) => $series->values()->map(fn ($v, $i) => [$x($i), round(100 - $height($v), 2)])->all();
                $line = \App\Support\ChartScale::smoothPath($points($data));
                $fill = $count > 1 ? $line.' L '.$x($count - 1).' 100 L '.$x(0).' 100 Z' : 'M 0 '.(100 - $height($data->first())).' L 100 '.(100 - $height($data->first())).' L 100 100 L 0 100 Z';
                $gradient = 'area-fill-'.uniqid();
            @endphp
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <linearGradient id="{{ $gradient }}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#00FF66" stop-opacity=".28"/>
                        <stop offset="1" stop-color="#00FF66" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <path d="{{ $fill }}" fill="url(#{{ $gradient }})"/>
                @if ($pair)
                    <path class="area-line alt" d="{{ \App\Support\ChartScale::smoothPath($points($pair)) }}"/>
                @endif
                <path class="area-line" d="{{ $line }}"/>
            </svg>

            @foreach ($data->values() as $i => $v)
                @if ($pair)
                    <i class="area-dot alt" style="left:{{ $x($i) }}%;bottom:{{ $height($pair->values()[$i] ?? 0) }}%"></i>
                @endif
                <i class="area-dot" style="left:{{ $x($i) }}%;bottom:{{ $height($v) }}%"></i>
            @endforeach

            {{-- One hover zone per label, showing its numbers. --}}
            <div class="area-hits">
                @foreach ($data as $label => $v)
                    @php $w = $pair[$label] ?? null; @endphp
                    <div title="{{ $label }}: {{ $value($v) }} {{ Str::lower($names[0]) }}{{ $pair ? ', '.$value($w ?? 0).' '.Str::lower($names[1]) : '' }}">
                        <small><b>{{ $value($v) }}</b>{{ $pair ? ' / '.$value($w ?? 0) : '' }}</small>
                    </div>
                @endforeach
            </div>
        @elseif ($pair)
            <div class="axis-bars axis-bars--pair">
                @foreach ($data as $label => $v)
                    @php $w = $pair[$label] ?? 0; @endphp
                    <div title="{{ $label }}: {{ $value($v) }} {{ Str::lower($names[0]) }}, {{ $value($w) }} {{ Str::lower($names[1]) }}">
                        @foreach ([[$v, ''], [$w, 'alt']] as [$amount, $class])
                            <span @class([$class, 'is-zero' => $amount <= 0])>
                                <small>{{ $value($amount) }}</small>
                                <i style="height:{{ $height($amount) }}%"></i>
                            </span>
                        @endforeach
                    </div>
                @endforeach
            </div>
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
