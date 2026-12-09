@extends('layouts.app')
@section('title', 'Members')

@section('content')
    @php
        $tones = ['Active' => 'green', 'Expiring soon' => 'orange', 'Expired' => 'red'];
        $q = request('q');   // current search text, carried through the chips, toggle and pager
    @endphp

    <h1>Members</h1>
    @include('partials.cards')

    <section class="panel alt">
        <h2 class="icon-title"><span class="material-symbols-outlined">group</span>All Members</h2>
        <div class="toolbar">
            @foreach (['All', ...$plans, 'Expiring soon', 'Expired'] as $option)
                <a href="{{ route('members.index', ['filter' => $option, 'view' => $view, 'q' => $q]) }}" @class(['chip', 'active' => $filter === $option])>{{ $option }}</a>
            @endforeach
            <span class="spacer"></span>

            {{-- Search icon that expands into a box; keeps the current filter chip and Table/Grid view --}}
            <form method="GET" action="{{ route('members.index') }}" role="search"
                  @class(['searchbox', 'open' => filled($q)])>
                <button type="button" class="searchbox__toggle" title="Search members" aria-label="Search members">
                    <span class="material-symbols-outlined">search</span>
                </button>
                <input type="search" name="q" value="{{ $q }}"
                       placeholder="Name, contact, or code…" aria-label="Search members" autocomplete="off">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <input type="hidden" name="view" value="{{ $view }}">
                @if (filled($q))
                    <a href="{{ route('members.index', ['filter' => $filter, 'view' => $view]) }}" class="searchbox__clear" title="Clear search">
                        <span class="material-symbols-outlined">close</span>
                    </a>
                @endif
            </form>

            <span class="toggle">
                <a href="{{ route('members.index', ['filter' => $filter, 'view' => 'table', 'q' => $q]) }}" @class(['active' => $view === 'table'])>Table</a>
                <a href="{{ route('members.index', ['filter' => $filter, 'view' => 'grid', 'q' => $q]) }}" @class(['active' => $view === 'grid'])>Grid</a>
            </span>
        </div>

        @if ($members->isEmpty())
            <p class="grey">
                @if (filled($q))
                    No members match “{{ $q }}”.
                @else
                    No members match this filter.
                @endif
            </p>
        @elseif ($view === 'grid')
            <div class="tiles">
                @foreach ($members as $member)
                    {{-- The same details as the table: plan, type, joined and expires. --}}
                    <article class="tile tile--card tile--{{ $tones[$member->status] }}">
                        <div class="tile__top">
                            <span class="avatar">{{ $member->initials }}</span>
                            <div class="tile__id">
                                <b title="{{ $member->name }}">{{ $member->name }}</b>
                                <small>{{ $member->plan }}</small>
                            </div>
                            <span @class(['badge', $tones[$member->status]])>{{ $member->status }}</span>
                        </div>

                        <dl class="tile__info">
                            <div><dt>Type</dt><dd>{{ $member->membership_type }}</dd></div>
                            <div><dt>Joined</dt><dd>{{ $member->joined_at->format('M j, Y') }}</dd></div>
                            <div><dt>Expires</dt><dd>@include('staff.partials.expiry')</dd></div>
                        </dl>
                    </article>
                @endforeach
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <tr><th>Name</th><th>Plan</th><th>Type</th><th>Joined</th><th>Expires</th><th>Status</th></tr>
                    @foreach ($members as $member)
                        <tr>
                            <td><span class="who"><span class="avatar">{{ $member->initials }}</span>{{ $member->name }}</span></td>
                            <td>{{ $member->plan }}</td>
                            <td>{{ $member->membership_type }}</td>
                            <td>{{ $member->joined_at->format('M j, Y') }}</td>
                            <td>{{ $member->expires_at->format('M j, Y') }}</td>
                            <td><span @class(['badge', $tones[$member->status]])>{{ $member->status }}</span></td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif

        @include('partials.pager', ['paginator' => $members])
    </section>

    {{-- What each plan costs. New sign-ups, at the desk and in the app, are charged these. --}}
    <section class="panel alt">
        <div class="panel-head">
            <h2 class="icon-title"><span class="material-symbols-outlined">sell</span>Plans &amp; Prices</h2>
            <button class="btn primary" data-open="add-plan">+ Add Plan</button>
        </div>
        <div class="table-wrap">
            <table>
                <tr><th>Plan</th><th>Price (₱)</th><th>Colour</th><th>Members</th><th></th></tr>
                @foreach ($planRows as $row)
                    <tr class="plan-form">
                        <td>{{ $row->name }}</td>
                        <td>
                            <input type="number" form="plan-form-{{ $row->id }}" name="price" min="0" step="0.01" value="{{ $row->price + 0 }}" required aria-label="{{ $row->name }} price">
                        </td>
                        <td>
                            <input type="color" form="plan-form-{{ $row->id }}" name="colour" value="{{ $row->colour }}" aria-label="{{ $row->name }} colour">
                        </td>
                        <td>{{ $row->members_count }}</td>
                        <td class="right">
                            <form id="plan-form-{{ $row->id }}" method="POST" action="{{ route('plans.update', $row) }}">
                                @csrf @method('PATCH')
                            </form>
                            <div class="inline" style="justify-content: flex-end;">
                                <button form="plan-form-{{ $row->id }}" class="btn small">Save</button>
                                {{-- Members keep the plan's name, so a plan in use cannot go. --}}
                                @if ($row->members_count === 0)
                                    <form method="POST" action="{{ route('plans.destroy', $row) }}" data-confirm="Delete the {{ $row->name }} plan? This cannot be undone." data-confirm-title="DELETE PLAN?" data-confirm-button="DELETE" data-confirm-icon="delete">
                                        @csrf @method('DELETE')
                                        <button class="btn small danger">Delete</button>
                                    </form>
                                @else
                                    <button type="button" class="btn small" disabled style="opacity: 0.4; cursor: not-allowed;" title="Cannot delete: {{ $row->members_count }} member(s) on this plan">Delete</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    </section>

    <dialog id="add-member">
        <h2>ADD MEMBER</h2>
        <form method="POST" action="{{ route('members.store') }}">
            @csrf
            @if ($errors->any()) <p class="error">{{ $errors->first() }}</p> @endif

            <label>Full name <input name="name" value="{{ old('name') }}" required></label>
            <label>Plan
                <select name="plan">
                    @foreach ($plans as $plan)
                        <option @selected(old('plan') === $plan)>{{ $plan }}</option>
                    @endforeach
                </select>
            </label>
            <label>Membership type
                <select name="membership_type">
                    @foreach ($types as $type)
                        <option @selected(old('membership_type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label>Amount paid (₱) <input type="number" name="amount" min="0" step="0.01" value="{{ old('amount', 0) }}" required></label>
            <label>Joined <input type="date" name="joined_at" value="{{ old('joined_at', today()->toDateString()) }}" required></label>
            <label>Expires <input type="date" name="expires_at" value="{{ old('expires_at', today()->addMonth()->toDateString()) }}" required></label>

            <div class="actions">
                <button type="button" class="btn" data-close>Cancel</button>
                <button class="btn primary">+ Add Member</button>
            </div>
        </form>
    </dialog>

    <dialog id="add-plan">
        <h2>ADD PLAN</h2>
        <form method="POST" action="{{ route('plans.store') }}">
            @csrf
            @if ($errors->plan->any()) <p class="error">{{ $errors->plan->first() }}</p> @endif
            <label>Name <input name="plan_name" value="{{ old('plan_name') }}" required></label>
            <label>Price (₱) <input type="number" name="price" min="0" step="0.01" value="{{ old('price') }}" required></label>
            <label>Chart colour <input type="color" name="colour" value="{{ old('colour', '#FFC107') }}"></label>

            <div class="actions">
                <button type="button" class="btn" data-close>Cancel</button>
                <button class="btn primary">+ Add Plan</button>
            </div>
        </form>
    </dialog>
    @if ($errors->plan->any())
        <script>document.getElementById('add-plan').showModal();</script>
    @endif

    <style>
        /* ---------- Grid view member cards ---------- */
        .tiles {
            display: grid; gap: 16px;
            grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
        }
        .tile--card {
            --accent: #22c55e;
            position: relative; display: flex; flex-direction: column; gap: 16px;
            min-width: 0; overflow: hidden; padding: 18px 18px 16px;
            border-radius: 16px; border: 1px solid #2f343d;
            transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease;
        }
        .tile--card.tile--orange { --accent: #f59e0b; }
        .tile--card.tile--red    { --accent: #ef4444; }
        /* thin status stripe along the top edge */
        .tile--card::before {
            content: ""; position: absolute; inset: 0 0 auto 0; height: 3px;
            background: var(--accent); opacity: .85;
        }
        .tile--card:hover {
            transform: translateY(-2px); border-color: var(--accent);
            box-shadow: 0 8px 24px rgba(0, 0, 0, .35);
        }

        /* Header: avatar, name + plan, status badge */
        .tile--card .tile__top { display: flex; align-items: center; gap: 12px; }
        .tile--card .avatar,
        .tile--card .badge { flex: none; }
        .tile--card .badge { white-space: nowrap; }
        .tile--card .tile__id { flex: 1 1 0; min-width: 0; }
        .tile--card .tile__id b {
            display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2;
            overflow: hidden; overflow-wrap: anywhere; line-height: 1.25;
        }
        .tile--card .tile__id small { display: block; margin-top: 2px; }

        /* Details: Type on its own row, Joined / Expires side by side */
        .tile--card .tile__info {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 16px; margin: 0; margin-top: auto;
            padding-top: 14px; border-top: 1px solid #2a2f38;
        }
        .tile--card .tile__info > div { min-width: 0; }
        .tile--card .tile__info > div:first-child { grid-column: 1 / -1; }
        .tile--card .tile__info dt {
            margin: 0 0 3px; font-size: 11px; font-weight: 600;
            letter-spacing: .08em; text-transform: uppercase; color: #8b93a1;
        }
        .tile--card .tile__info dd {
            margin: 0; font-size: 15px; font-weight: 600; line-height: 1.3;
            overflow-wrap: anywhere;
        }

        /* Search icon that expands into a box */
        .searchbox {
            display: flex; align-items: center; height: 42px; border-radius: 12px;
            background: #12141a; border: 1px solid #2f343d; overflow: hidden;
            transition: border-color .15s;
        }
        .searchbox:hover,
        .searchbox.open { border-color: #22c55e; }

        .searchbox__toggle {
            display: grid; place-items: center; width: 40px; height: 40px; flex: none;
            padding: 0; background: none; border: 0; color: #9ca3af; cursor: pointer;
            transition: color .15s;
        }
        .searchbox:hover .searchbox__toggle,
        .searchbox.open .searchbox__toggle { color: #22c55e; }

        .searchbox input[type="search"] {
            width: 0; opacity: 0; padding: 0; border: 0; outline: 0;
            background: transparent; color: #fff; font-size: 14px;
            transition: width .2s ease, opacity .2s ease;
        }
        .searchbox.open input[type="search"] { width: 220px; opacity: 1; }
        .searchbox input::placeholder { color: #6b7280; }

        .searchbox__clear {
            display: none; place-items: center; width: 32px; flex: none;
            color: #8b93a1; text-decoration: none;
        }
        .searchbox.open .searchbox__clear { display: grid; }
        .searchbox__clear:hover { color: #fff; }

        @media (max-width: 600px) {
            .searchbox.open input[type="search"] { width: 150px; }
        }
    </style>

    <script>
        // Search icon: click to open, click again to search (or close if empty)
        (() => {
            const searchBox = document.querySelector('.searchbox');
            if (!searchBox) return;

            const searchInput = searchBox.querySelector('input[name="q"]');
            const closeIfEmpty = () => {
                if (searchInput.value.trim() === '') searchBox.classList.remove('open');
            };

            searchBox.querySelector('.searchbox__toggle').addEventListener('click', () => {
                if (searchBox.classList.contains('open')) {
                    searchInput.value.trim() ? searchBox.requestSubmit() : closeIfEmpty();
                } else {
                    searchBox.classList.add('open');
                    searchInput.focus();
                }
            });

            searchInput.addEventListener('keydown', e => { if (e.key === 'Escape') { closeIfEmpty(); searchInput.blur(); } });
            document.addEventListener('click', e => { if (!searchBox.contains(e.target)) closeIfEmpty(); });
        })();
    </script>
@endsection