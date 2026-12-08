@extends('layouts.app')
@section('title', 'Staff Management')

@section('content')
    @php $tones = ['Active' => 'green', 'Inactive' => 'red']; @endphp

    <h1>Staff Management</h1>
    @include('partials.cards')

    <section class="panel alt">
        <div class="panel-head">
            <h2 class="icon-title">
                <span class="material-symbols-outlined">badge</span>Staff List
                <small class="grey">{{ $staff->total() }} {{ Str::plural('person', $staff->total()) }}</small>
            </h2>
            <button class="btn primary" data-open="add-staff">+ Add Staff</button>
        </div>

        <div class="table-wrap">
            <table>
                <tr><th>Staff</th><th>Username</th><th>Role</th><th>Shift</th><th>Status</th><th>Last login</th><th></th></tr>
                @forelse ($staff as $person)
                    <tr>
                        <td><span class="who"><span class="avatar">{{ $person->initials }}</span>{{ $person->name }}</span></td>
                        {{-- Rows from before logins were linked have none and cannot sign in. --}}
                        <td>@if ($person->user) {{ $person->user->username }} @else <span class="badge grey">NO LOGIN</span> @endif</td>
                        <td>{{ $person->role }}</td>
                        <td>{{ $person->shift_label }}</td>
                        <td><span @class(['badge', $tones[$person->status] ?? 'grey'])>{{ strtoupper($person->status) }}</span></td>
                        <td>{{ $person->last_login_at?->format('M j, g:i A') ?? 'Never' }}</td>
                        <td class="right">
                        {{-- Your own login, or an owner's, is not changed from here. --}}
                        @unless ($person->user && ($person->user->role === 'Owner' || $person->user->is(auth()->user())))
                            {{-- Pencil menu: status and delete --}}
                            <details class="menu">
                                <summary title="Edit status"><span class="material-symbols-outlined">edit</span></summary>
                                <div class="menu-list">
                                    <form method="POST" action="{{ route('staff.update', $person) }}">
                                        @csrf @method('PATCH')
                                        @foreach ($statuses as $status)
                                            <button name="status" value="{{ $status }}" @class(['current' => $person->status === $status])>
                                                <i @class(['dot', $tones[$status]])></i>{{ $status }}
                                            </button>
                                        @endforeach
                                    </form>
                                    <hr>
                                    <form method="POST" action="{{ route('staff.destroy', $person) }}" data-confirm="Remove {{ $person->name }} from the staff list? Their account will be deleted and this cannot be undone."
                                        data-confirm-title="DELETE STAFF?" data-confirm-button="DELETE" data-confirm-icon="delete">
                                        @csrf @method('DELETE')
                                        <button class="red"><span class="material-symbols-outlined">delete</span>Delete</button>
                                    </form>
                                </div>
                            </details>
                        @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No staff yet.</td></tr>
                @endforelse
            </table>
        </div>

        @include('partials.pager', ['paginator' => $staff])
    </section>

    <dialog id="add-staff">
        <h2>ADD STAFF</h2>
        <form method="POST" action="{{ route('staff.store') }}">
            @csrf
            @if ($errors->any()) <p class="error">{{ $errors->first() }}</p> @endif

            <label>Full name <input name="name" value="{{ old('name') }}" required></label>
            <label>Username <input name="username" value="{{ old('username') }}" autocomplete="off" required></label>
            <label>Email <input type="email" name="email" value="{{ old('email') }}" autocomplete="off" required></label>
            <label>Starting password @include('partials.password-input', ['name' => 'password', 'autocomplete' => 'new-password', 'minlength' => 8])</label>
            <label>Shift start <input type="time" name="shift_start" value="{{ old('shift_start', '06:00') }}" required></label>
            <label>Status
                <select name="status">
                    @foreach ($statuses as $status)
                        <option @selected(old('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>

            <div class="actions">
                <button type="button" class="btn" data-close>Cancel</button>
                <button class="btn primary">+ Add Staff</button>
            </div>
        </form>
    </dialog>
@endsection