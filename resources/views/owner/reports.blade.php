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
            {{-- View first: the CSV can only be downloaded from inside the preview. --}}
            <button type="button" class="btn" data-log-view
                    data-title="Sales: {{ $periods[$period] }}"
                    data-noun="payments"
                    data-preview="{{ route('reports.preview', ['period' => $period]) }}"
                    data-export="{{ route('reports.export', ['period' => $period]) }}">
                <span class="material-symbols-outlined">visibility</span>View Sales
            </button>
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
        {{-- View first: the CSV can only be downloaded from inside the preview. --}}
        <div class="log">
            <span>Today's check-in log</span>
            <button type="button" class="btn" data-log-view
                    data-noun="check-ins"
                    data-title="Today's check-in log"
                    data-preview="{{ route('checkins.preview') }}"
                    data-export="{{ route('checkins.export') }}">
                <span class="material-symbols-outlined">visibility</span>View
            </button>
        </div>
        <div class="log">
            <span>All check-ins</span>
            <button type="button" class="btn" data-log-view
                    data-noun="check-ins"
                    data-title="All check-ins"
                    data-preview="{{ route('checkins.preview', ['all' => 1]) }}"
                    data-export="{{ route('checkins.export', ['all' => 1]) }}">
                <span class="material-symbols-outlined">visibility</span>View
            </button>
        </div>
    </section>

    <dialog id="log-preview" class="preview-dialog">
        <div class="preview-head">
            <h2 id="log-preview-title">LOG</h2>
            <button type="button" class="preview-x" data-preview-close aria-label="Close">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <p class="preview-note grey" id="log-preview-note"></p>

        <div class="table-wrap preview-body">
            <p class="report-empty" id="log-preview-state">Loading…</p>
            <table id="log-preview-table" hidden>
                <thead></thead>
                <tbody></tbody>
            </table>
        </div>

        <div class="actions">
            <button type="button" class="btn" data-preview-close>Close</button>
            <a class="btn primary" id="log-preview-download" href="#">
                <span class="material-symbols-outlined">download</span>Download CSV
            </a>
        </div>
    </dialog>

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

        /* Check-in preview dialog */
        .preview-dialog { width: min(860px, calc(100vw - 32px)); max-width: none; }
        .preview-dialog[open] { display: flex; flex-direction: column; gap: 12px; max-height: calc(100vh - 64px); }
        .preview-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .preview-head h2 { margin: 0; }
        .preview-x { display: grid; place-items: center; width: 36px; height: 36px; padding: 0; background: none; border: 0; border-radius: 10px; color: var(--grey); cursor: pointer; }
        .preview-x:hover { color: #fff; background: rgba(255, 255, 255, .06); }
        .preview-note { margin: 0; font-size: 13px; }
        .preview-note:empty { display: none; }
        .preview-body { flex: 1 1 auto; min-height: 120px; overflow: auto; }
        .preview-body thead th { position: sticky; top: 0; z-index: 1; background: #1b1e25; }
        .preview-dialog .actions { display: flex; justify-content: flex-end; gap: 10px; }
        .preview-dialog .actions .btn { text-decoration: none; }
    </style>

    <script>
        // View a log (check-ins or sales) in a dialog; the CSV download lives inside it.
        (() => {
            const dialog = document.getElementById('log-preview');
            if (!dialog) return;

            const title = document.getElementById('log-preview-title');
            const note = document.getElementById('log-preview-note');
            const state = document.getElementById('log-preview-state');
            const table = document.getElementById('log-preview-table');
            const download = document.getElementById('log-preview-download');
            let requestId = 0;

            const showState = text => { state.textContent = text; state.hidden = false; table.hidden = true; };

            async function openPreview(button) {
                const id = ++requestId;   // ignore late responses if another log was opened since
                const noun = button.dataset.noun || 'rows';
                title.textContent = button.dataset.title.toUpperCase();
                download.href = button.dataset.export;
                note.textContent = '';
                showState('Loading…');
                if (!dialog.open) dialog.showModal();

                try {
                    const res = await fetch(button.dataset.preview, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error(res.status);
                    const data = await res.json();
                    if (id !== requestId) return;

                    if (!data.rows.length) { showState(`No ${noun} to show.`); return; }

                    const head = table.tHead; const body = table.tBodies[0];
                    head.replaceChildren(); body.replaceChildren();

                    const headRow = head.insertRow();
                    data.columns.forEach(c => { const th = document.createElement('th'); th.textContent = c; headRow.append(th); });
                    data.rows.forEach(r => {
                        const tr = body.insertRow();
                        r.forEach(v => { tr.insertCell().textContent = v ?? ''; });
                    });

                    note.textContent = data.total > data.rows.length
                        ? `Showing the latest ${data.rows.length} of ${data.total} ${noun}. The CSV has all of them.`
                        : `${data.total} ${noun}`;
                    state.hidden = true; table.hidden = false;
                } catch (e) {
                    if (id === requestId) showState('Could not load the data. Please try again.');
                }
            }

            document.querySelectorAll('[data-log-view]').forEach(b => b.addEventListener('click', () => openPreview(b)));
            dialog.querySelectorAll('[data-preview-close]').forEach(b => b.addEventListener('click', () => dialog.close()));
            dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });   // click on backdrop
        })();
    </script>
@endsection