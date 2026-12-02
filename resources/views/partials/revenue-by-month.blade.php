{{-- Revenue by Month for the owner Analytics page.
     Needs: $monthlyRevenue, $topMonth, $year, $canPrev, $canNext (from DashboardController@analytics). --}}
@php
    $yearTotal = (float) $monthlyRevenue->sum();
    // Averaged over the months that have begun: all twelve for a past year.
    $monthsSoFar = $year < now()->year ? 12 : now()->month;
    $average = $yearTotal / max($monthsSoFar, 1);
@endphp

<div class="grid">
    <section class="panel" id="revenue-by-month">
        <div class="panel-head">
            <h2 class="icon-title"><span class="material-symbols-outlined">bar_chart</span>Revenue by Month</h2>
            <div class="year-nav" aria-label="Choose year">
                @if ($canPrev)
                    <a href="{{ route('analytics', ['year' => $year - 1]) }}#revenue-by-month" aria-label="Previous year">‹</a>
                @else
                    <span class="is-disabled" aria-hidden="true">‹</span>
                @endif
                <b>{{ $year }}</b>
                @if ($canNext)
                    <a href="{{ route('analytics', ['year' => $year + 1]) }}#revenue-by-month" aria-label="Next year">›</a>
                @else
                    <span class="is-disabled" aria-hidden="true">›</span>
                @endif
            </div>
        </div>

        <div class="rev-stats">
            <div class="rev-stat">
                <span>Total {{ $year }}</span>
                <b>₱{{ number_format($yearTotal) }}</b>
            </div>
            <div class="rev-stat">
                <span>Best month</span>
                <b @class(['green' => $topMonth])>{{ $topMonth ? $topMonth.' · ₱'.number_format($monthlyRevenue[$topMonth]) : '—' }}</b>
            </div>
            <div class="rev-stat">
                <span>Monthly average</span>
                <b>₱{{ number_format($average) }}</b>
            </div>
        </div>

        @if ($yearTotal > 0)
            @include('partials.axis-chart', [
                'data' => $monthlyRevenue,
                'money' => true,
                'top' => $topMonth,
                'yTitle' => 'Revenue (₱)',
                'xTitle' => 'Month',
                'tip' => fn ($month, $amount) => "{$month} {$year}: ₱".number_format($amount).' ('.round($amount / $yearTotal * 100).'% of the year)',
            ])
        @else
            <p class="rev-empty">No payments recorded in {{ $year }}.</p>
        @endif
    </section>
</div>

<style>
    #revenue-by-month { scroll-margin-top: 90px; }

    .year-nav { display: flex; align-items: center; gap: 6px; }
    .year-nav b { min-width: 52px; text-align: center; font-size: 16px; }
    .year-nav a, .year-nav span {
        width: 36px; height: 36px; display: grid; place-items: center;
        background-color: #121212; border: 1px solid #2a2a2a; border-radius: 8px;
        color: #fff; font-size: 20px; line-height: 1; text-decoration: none; user-select: none;
    }
    .year-nav a:hover { border-color: #22c55e; color: #22c55e; }
    .year-nav .is-disabled { opacity: .3; cursor: default; }

    .rev-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin: 4px 0 6px; border: 1px solid var(--line); border-radius: 10px; background: rgba(255,255,255,.02); }
    .rev-stat { padding: 12px 16px; min-width: 0; }
    .rev-stat + .rev-stat { border-left: 1px solid var(--line); }
    .rev-stat span { display: block; color: var(--grey); font-size: 12px; }
    .rev-stat b { display: block; margin-top: 4px; color: #fff; font-size: 18px; font-weight: 800; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rev-stat b.green { color: var(--green); }
    @media (max-width: 600px) {
        .rev-stats { grid-template-columns: 1fr; }
        .rev-stat + .rev-stat { border-left: 0; border-top: 1px solid var(--line); }
    }

    .rev-empty { margin: 28px 0 12px; text-align: center; color: #8b93a1; }
</style>