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
                <form method="GET" action="{{ route('staff.dashboard') }}" id="range-form">
                    <button type="button" id="range-btn" class="range-btn"
                            title="{{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }}"
                            aria-label="Select date range">
                        <span class="material-symbols-outlined">calendar_month</span>
                    </button>
                    <input type="text" id="range-picker" class="range-hidden" tabindex="-1" aria-hidden="true">
                    <input type="hidden" name="from" id="range-from" value="{{ $from->toDateString() }}">
                    <input type="hidden" name="to" id="range-to" value="{{ $to->toDateString() }}">
                </form>
            </div>

            <div class="spark">
                <svg viewBox="0 0 100 100" preserveAspectRatio="none">
                    <polyline points="{{ $inPoints }}"></polyline>
                    <polyline class="alt" points="{{ $outPoints }}"></polyline>
                </svg>
            </div>
            <div class="spark-labels">
                @foreach ($labels as $label)
                    <span>{{ $label[0] }}<small>{{ $label[1] }}</small></span>
                @endforeach
            </div>
            <div class="chart-key">
                <span><i></i>Check-ins</span>
                <span><i class="alt"></i>Check-outs</span>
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

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/themes/dark.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>

    <script>
        (function () {
            const fromInput = document.getElementById('range-from');
            const toInput = document.getElementById('range-to');
            const fmt = d => flatpickr.formatDate(d, 'Y-m-d');

            const btn = document.getElementById('range-btn');

            const fp = flatpickr('#range-picker', {
                mode: 'range',
                dateFormat: 'Y-m-d',
                clickOpens: false,
                positionElement: btn,
                position: 'below right',
                ignoredFocusElements: [btn],
                defaultDate: [fromInput.value, toInput.value],
                onClose: function (dates) {
                    if (dates.length !== 2) return;

                    const from = fmt(dates[0]);
                    const to = fmt(dates[1]);

                    // Only reload if the range actually changed.
                    if (from === fromInput.value && to === toInput.value) return;

                    fromInput.value = from;
                    toInput.value = to;
                    document.getElementById('range-form').submit();
                }
            });

            btn.addEventListener('click', () => fp.toggle());
        })();
    </script>

    <style>
        .range-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: #1c1c1c;
            color: #fff;
            border: 1px solid #333;
            border-radius: 8px;
            cursor: pointer;
        }
        .range-btn:hover { border-color: #00ff66; color: #00ff66; }

        /* X-axis labels: day number, month underneath */
        .spark-labels span {
            display: flex;
            flex-direction: column;
            align-items: center;
            line-height: 1.3;
            font-size: 14px;
        }
        .spark-labels span small {
            display: block;
            min-height: 1.3em;
            font-size: 12px;
            font-weight: 600;
            color: #00ff66;
        }
        .range-hidden {
            position: absolute;
            width: 0;
            height: 0;
            opacity: 0;
            pointer-events: none;
            border: 0;
            padding: 0;
        }

        /* ---------- Calendar theme (dark panel + green accent) ---------- */
        .flatpickr-calendar {
            --fp-bg: #1c1c1c;
            --fp-hover: #2c2c2c;
            --fp-border: #333;
            --fp-text: #f2f2f2;
            --fp-muted: #6b6b6b;
            --fp-accent: #00ff66;
            --fp-range: #12301f;

            background: var(--fp-bg);
            border: 1px solid var(--fp-border);
            border-radius: 12px;
            box-shadow: 0 14px 36px rgba(0, 0, 0, .55);
            padding: 6px;
            margin-top: 6px;
        }
        .flatpickr-calendar.arrowTop:before,
        .flatpickr-calendar.arrowTop:after,
        .flatpickr-calendar.arrowBottom:before,
        .flatpickr-calendar.arrowBottom:after { display: none; }

        /* Header */
        .flatpickr-calendar .flatpickr-months .flatpickr-month,
        .flatpickr-calendar .flatpickr-weekdays,
        .flatpickr-calendar span.flatpickr-weekday {
            background: transparent;
        }
        .flatpickr-calendar .flatpickr-current-month,
        .flatpickr-calendar .flatpickr-current-month .flatpickr-monthDropdown-months,
        .flatpickr-calendar .flatpickr-current-month input.cur-year {
            color: var(--fp-text);
            font-weight: 600;
        }
        .flatpickr-calendar .flatpickr-current-month .flatpickr-monthDropdown-months,
        .flatpickr-calendar .numInputWrapper { border-radius: 6px; }
        .flatpickr-calendar .flatpickr-current-month .flatpickr-monthDropdown-months:hover,
        .flatpickr-calendar .numInputWrapper:hover { background: var(--fp-hover); }
        .flatpickr-calendar .flatpickr-monthDropdown-months .flatpickr-monthDropdown-month {
            background: var(--fp-bg);
            color: var(--fp-text);
        }
        .flatpickr-calendar .numInputWrapper span.arrowUp:after { border-bottom-color: var(--fp-muted); }
        .flatpickr-calendar .numInputWrapper span.arrowDown:after { border-top-color: var(--fp-muted); }
        .flatpickr-calendar .numInputWrapper span { border-color: var(--fp-border); }

        /* Prev / next arrows */
        .flatpickr-calendar .flatpickr-prev-month svg,
        .flatpickr-calendar .flatpickr-next-month svg { fill: var(--fp-text); }
        .flatpickr-calendar .flatpickr-prev-month:hover svg,
        .flatpickr-calendar .flatpickr-next-month:hover svg { fill: var(--fp-accent); }

        /* Weekday labels */
        .flatpickr-calendar span.flatpickr-weekday {
            color: var(--fp-muted);
            font-weight: 600;
        }

        /* Days */
        .flatpickr-calendar .flatpickr-day {
            color: var(--fp-text);
            border-radius: 8px;
            border-color: transparent;
        }
        .flatpickr-calendar .flatpickr-day:hover,
        .flatpickr-calendar .flatpickr-day:focus {
            background: var(--fp-hover);
            border-color: var(--fp-hover);
        }
        .flatpickr-calendar .flatpickr-day.prevMonthDay,
        .flatpickr-calendar .flatpickr-day.nextMonthDay,
        .flatpickr-calendar .flatpickr-day.flatpickr-disabled,
        .flatpickr-calendar .flatpickr-day.flatpickr-disabled:hover {
            color: #4a4a4a;
            background: transparent;
            border-color: transparent;
        }
        .flatpickr-calendar .flatpickr-day.today {
            border-color: var(--fp-accent);
        }
        .flatpickr-calendar .flatpickr-day.today:hover,
        .flatpickr-calendar .flatpickr-day.today:focus {
            background: var(--fp-hover);
            border-color: var(--fp-accent);
            color: var(--fp-text);
        }

        /* Range: solid tint in between, green caps on the ends */
        .flatpickr-calendar .flatpickr-day.inRange,
        .flatpickr-calendar .flatpickr-day.prevMonthDay.inRange,
        .flatpickr-calendar .flatpickr-day.nextMonthDay.inRange {
            background: var(--fp-range);
            border-color: var(--fp-range);
            color: var(--fp-text);
            border-radius: 0;
            box-shadow: -5px 0 0 var(--fp-range), 5px 0 0 var(--fp-range);
        }
        .flatpickr-calendar .flatpickr-day.selected,
        .flatpickr-calendar .flatpickr-day.startRange,
        .flatpickr-calendar .flatpickr-day.endRange,
        .flatpickr-calendar .flatpickr-day.selected:hover,
        .flatpickr-calendar .flatpickr-day.startRange:hover,
        .flatpickr-calendar .flatpickr-day.endRange:hover,
        .flatpickr-calendar .flatpickr-day.selected:focus,
        .flatpickr-calendar .flatpickr-day.startRange:focus,
        .flatpickr-calendar .flatpickr-day.endRange:focus,
        .flatpickr-calendar .flatpickr-day.selected.inRange,
        .flatpickr-calendar .flatpickr-day.startRange.inRange,
        .flatpickr-calendar .flatpickr-day.endRange.inRange,
        .flatpickr-calendar .flatpickr-day.selected.prevMonthDay,
        .flatpickr-calendar .flatpickr-day.startRange.prevMonthDay,
        .flatpickr-calendar .flatpickr-day.endRange.prevMonthDay,
        .flatpickr-calendar .flatpickr-day.selected.nextMonthDay,
        .flatpickr-calendar .flatpickr-day.startRange.nextMonthDay,
        .flatpickr-calendar .flatpickr-day.endRange.nextMonthDay {
            background: var(--fp-accent);
            border-color: var(--fp-accent);
            color: #000;
            font-weight: 700;
        }
        .flatpickr-calendar .flatpickr-day.startRange { border-radius: 8px 0 0 8px; }
        .flatpickr-calendar .flatpickr-day.endRange { border-radius: 0 8px 8px 0; }
        .flatpickr-calendar .flatpickr-day.startRange.endRange { border-radius: 8px; }
        .flatpickr-calendar .flatpickr-day.selected.startRange + .endRange:not(:nth-child(7n+1)),
        .flatpickr-calendar .flatpickr-day.startRange.startRange + .endRange:not(:nth-child(7n+1)),
        .flatpickr-calendar .flatpickr-day.endRange.startRange + .endRange:not(:nth-child(7n+1)) {
            box-shadow: -10px 0 0 var(--fp-accent);
        }
    </style>
@endsection