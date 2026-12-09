@extends($layout)
@section('title', 'Notifications')

@section('content')
    <h1>Notifications</h1>

    <section class="panel">
        <div class="panel-head">
            <h2 class="icon-title">
                <span class="material-symbols-outlined">notifications</span>All Notifications
                @if ($unread)
                    <span class="badge green">{{ $unread }} new</span>
                @endif
            </h2>
            @if ($unread)
                <form method="POST" action="{{ route($routes.'.read') }}">
                    @csrf
                    <button class="btn">Mark all as read</button>
                </form>
            @endif
        </div>

        <div class="toolbar">
            @foreach ($filters as $option)
                <a href="{{ route($routes, ['filter' => $option]) }}" @class(['chip', 'active' => $filter === $option])>{{ $option }}</a>
            @endforeach
        </div>
    </section>

    @forelse ($notifications as $notification)
        <section @class(['panel', 'note', 'read' => $notification->isReadIn($portal)])>
            <span @class(['note-icon', $notification->colour])>
                <span class="material-symbols-outlined">{{ $notification->icon }}</span>
            </span>
            <div>
                <b>{{ $notification->title }}</b>
                <p>{{ $notification->body }}</p>
                <small>{{ $notification->created_at->diffForHumans() }}</small>
            </div>
            @unless ($notification->isReadIn($portal))
                <form method="POST" action="{{ route($routes.'.read-one', $notification) }}">
                    @csrf
                    <button class="icon-btn" title="Mark as read" aria-label="Mark as read">
                        <span class="material-symbols-outlined">done</span>
                    </button>
                </form>
                <i class="unread"></i>
            @endunless
        </section>
    @empty
        <section class="panel center grey">No notifications found.</section>
    @endforelse

    @include('partials.pager', ['paginator' => $notifications])
@endsection
