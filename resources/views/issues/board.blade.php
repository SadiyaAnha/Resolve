@extends('layouts.app')

@section('title', 'All issues')

@section('content')
    <div class="page-head">
        <h1>All issues</h1>
        @can('create', \App\Models\Issue::class)
            <a class="button" href="{{ route('issues.create') }}">Report an issue</a>
        @endcan
    </div>
    <p class="lede">
        Issues reported by students across campus.
        @if (auth()->user()->isStudent())
            Press <strong>▲</strong> on an issue that affects you too. Press it again to take your vote back.
        @endif
    </p>

    @if ($top->isEmpty())
        <p class="empty">No open issues right now.</p>
    @else
        <section class="board-section">
            <h2>Top priority</h2>
            <ol class="board">
                @foreach ($top as $issue)
                    @include('issues._board_item', ['top' => true])
                @endforeach
            </ol>
        </section>

        <section class="board-section">
            <h2>All other issues <span class="muted">· newest first</span></h2>
            @if ($others->isEmpty())
                <p class="empty">No other issues.</p>
            @else
                <ul class="board">
                    @foreach ($others as $issue)
                        @include('issues._board_item')
                    @endforeach
                </ul>
                {{ $others->links('pagination::simple-default') }}
            @endif
        </section>
    @endif

    <section class="board-section">
        <h2>All resolved <span class="muted">· most recently resolved first</span></h2>
        @if ($resolved->isEmpty())
            <p class="empty">No issues have been resolved yet.</p>
        @else
            <ul class="board">
                @foreach ($resolved as $issue)
                    @include('issues._resolved_item')
                @endforeach
            </ul>
            {{ $resolved->links('pagination::simple-default') }}
        @endif
    </section>

    @includeWhen(auth()->user()->isAdmin(), 'moderation._delete_dialog')
@endsection
