@extends('layouts.app')
@section('title', 'Audit Logs')

@section('content')
    <h1>Audit Logs</h1>

    <section class="panel alt">
        @forelse ($logs as $log)
            <div class="log">
                <time>{{ $log->created_at->isToday() ? 'Today '.$log->created_at->format('g:i A') : $log->created_at->format('M j, g:i A') }}</time>
                <i class="dot"></i>
                <span><b>{{ $log->user_name }}</b> {{ $log->action }}</span>
            </div>
        @empty
            <p class="grey">Nothing logged yet.</p>
        @endforelse

        @include('partials.pager', ['paginator' => $logs])
    </section>
@endsection
