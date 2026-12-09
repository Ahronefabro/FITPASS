{{--
    Date range picker for the Check-ins Overview: a month calendar where a
    From and To day are picked. It sends ?from=YYYY-MM-DD&to=YYYY-MM-DD.
    Needs: $range (App\Support\DateRange), $action (url).
--}}
<details class="menu range-picker" data-range-picker
    data-from="{{ $range->start->toDateString() }}"
    data-to="{{ $range->end->toDateString() }}"
    data-today="{{ today()->toDateString() }}">
    <summary class="range-trigger" title="Choose the dates to show">
        <span class="material-symbols-outlined">calendar_month</span>
        <span class="range-trigger-label">{{ $range->label() }}</span>
        <span class="material-symbols-outlined range-caret">expand_more</span>
    </summary>

    <div class="range-pop">
        <form class="range-cal" method="GET" action="{{ $action }}">
            <div class="range-cal-head">
                <button type="button" class="icon-btn" data-cal-prev aria-label="Previous month">
                    <span class="material-symbols-outlined">chevron_left</span>
                </button>
                <b data-cal-title></b>
                <button type="button" class="icon-btn" data-cal-next aria-label="Next month">
                    <span class="material-symbols-outlined">chevron_right</span>
                </button>
            </div>

            <div class="range-cal-week" aria-hidden="true">
                @foreach (['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] as $day)
                    <span>{{ $day }}</span>
                @endforeach
            </div>
            <div class="range-cal-grid" data-cal-grid></div>

            <div class="range-cal-sel">
                <div><small>FROM</small><b data-cal-from>—</b></div>
                <span class="material-symbols-outlined">arrow_forward</span>
                <div><small>TO</small><b data-cal-to>—</b></div>
            </div>
            <p class="range-cal-hint" data-cal-hint>Pick the first day, then the last day.</p>

            <input type="hidden" name="from">
            <input type="hidden" name="to">
            <div class="range-cal-actions">
                <button type="button" class="btn" data-cal-cancel>Cancel</button>
                <button class="btn primary" data-cal-apply disabled>Apply</button>
            </div>
        </form>
    </div>
</details>

@once
<script>
    document.querySelectorAll('[data-range-picker]').forEach(picker => {
        const $ = selector => picker.querySelector(selector);
        const grid = $('[data-cal-grid]');
        const form = $('.range-cal');
        const today = picker.dataset.today;
        const months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

        // Dates are kept as 'YYYY-MM-DD' strings, which also sort in date order.
        const pad = n => String(n).padStart(2, '0');
        const iso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
        const pretty = value => {
            const [y, m, d] = value.split('-').map(Number);
            const label = `${months[m - 1].slice(0, 3)} ${d}`;
            return y === Number(today.slice(0, 4)) ? label : `${label}, ${y}`;
        };

        let from, to, hover, view;

        // Start from the range on screen, shown in the month of its last day.
        const reset = () => {
            from = picker.dataset.from;
            to = picker.dataset.to;
            hover = null;
            const last = (to > today ? today : to).split('-').map(Number);
            view = { y: last[0], m: last[1] - 1 };
            draw();
        };

        // Rebuild the month's day buttons. Only done when the month changes:
        // picking a day just restyles them (see paint), because a button taken
        // out of the page mid-click would count as a click outside and close it.
        const draw = () => {
            $('[data-cal-title]').textContent = `${months[view.m]} ${view.y}`;
            const first = new Date(view.y, view.m, 1);
            const blanks = (first.getDay() + 6) % 7; // weeks start on Monday
            const total = new Date(view.y, view.m + 1, 0).getDate();

            grid.innerHTML = '';
            for (let i = 0; i < blanks; i++) grid.appendChild(document.createElement('span'));
            for (let d = 1; d <= total; d++) {
                const day = document.createElement('button');
                day.type = 'button';
                day.textContent = d;
                day.dataset.date = iso(view.y, view.m, d);
                // No check-ins can exist after today.
                day.disabled = day.dataset.date > today;
                grid.appendChild(day);
            }

            // Nothing to see in months after this one.
            $('[data-cal-next]').disabled = iso(view.y, view.m, 1) >= today.slice(0, 8) + '01';
            paint();
        };

        const paint = () => {
            // While only From is picked, the hovered day previews the range.
            const end = to ?? hover;
            const [lo, hi] = end && end < from ? [end, from] : [from, end ?? from];

            grid.querySelectorAll('button').forEach(day => {
                const date = day.dataset.date;
                day.classList.toggle('today', date === today);
                day.classList.toggle('edge', date === lo || date === hi);
                day.classList.toggle('in-range', date > lo && date < hi);
                day.classList.toggle('preview', !to && date > lo && date <= hi);
            });

            $('[data-cal-from]').textContent = from ? pretty(lo) : '—';
            $('[data-cal-to]').textContent = to ? pretty(hi) : '—';
            $('[data-cal-hint]').textContent = to ? `${count(lo, hi)} selected` : 'Now pick the last day.';
            $('[data-cal-apply]').disabled = !to;
            form.elements.from.value = lo;
            form.elements.to.value = hi;
        };

        const count = (a, b) => {
            const days = Math.round((new Date(b) - new Date(a)) / 864e5) + 1;
            return days === 1 ? '1 day' : `${days} days`;
        };

        grid.addEventListener('click', e => {
            const day = e.target.closest('button[data-date]');
            if (!day || day.disabled) return;

            // A third click starts a new range.
            if (!from || to) {
                from = day.dataset.date;
                to = null;
            } else {
                to = day.dataset.date;
            }
            paint();
        });

        grid.addEventListener('mouseover', e => {
            const day = e.target.closest('button[data-date]');
            if (to || !day || day.disabled) return;
            hover = day.dataset.date;
            paint();
        });

        const move = step => {
            const next = new Date(view.y, view.m + step, 1);
            view = { y: next.getFullYear(), m: next.getMonth() };
            draw();
        };
        $('[data-cal-prev]').addEventListener('click', () => move(-1));
        $('[data-cal-next]').addEventListener('click', () => move(1));

        $('[data-cal-cancel]').addEventListener('click', () => picker.open = false);
        picker.addEventListener('keydown', e => e.key === 'Escape' && (picker.open = false));

        // Opening always starts from what the chart shows; the first click
        // on a day then begins a fresh range.
        picker.addEventListener('toggle', () => {
            if (!picker.open) return;
            reset();
            to = picker.dataset.to;
            paint();
        });
        reset();
    });
</script>
@endonce
