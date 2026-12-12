@extends('layouts.app')

@section('title', 'Issues')

@section('content')
    <div class="page-head">
        <h1>
            @if (auth()->user()->isStudent())
                My issues
            @elseif (auth()->user()->isStaff())
                Issues assigned to me
            @else
                Manage issues
            @endif
        </h1>

        @can('create', \App\Models\Issue::class)
            <a class="button" href="{{ route('issues.create') }}">Report an issue</a>
        @endcan
    </div>

    @if ($issues->isEmpty())
        <p class="empty">
            @if (auth()->user()->isStudent())
                You have not reported any issues. Use "Report an issue" to add your first one.
            @elseif (auth()->user()->isStaff())
                No issues are assigned to you right now.
            @else
                No issues have been reported yet.
            @endif
        </p>
    @else
        <table class="issues">
            <thead>
                <tr>
                    @if ($ranked)
                        <th scope="col" class="rank-col">Rank</th>
                    @endif
                    <th scope="col">Issue</th>
                    <th scope="col">Status</th>
                    <th scope="col">Votes</th>
                    <th scope="col" class="hide-small">Reported by</th>
                    <th scope="col" class="hide-small">Assigned to</th>
                    @if (auth()->user()->isAdmin())
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($issues as $issue)
                    <tr>
                        @if ($ranked)
                            <td class="rank-col"><span class="rank">{{ $issues->firstItem() + $loop->index }}</span></td>
                        @endif
                        <td>
                            <a href="{{ route('issues.show', $issue) }}">#{{ $issue->id }} {{ $issue->title }}</a>
                            <div class="muted">{{ $issue->location_details }}</div>
                        </td>
                        <td>@include('partials.status', ['status' => $issue->status])</td>
                        <td><span class="vote-pill">▲ {{ $issue->votes_count }}</span></td>
                        <td class="hide-small">{{ $issue->student->name }}</td>
                        <td class="hide-small">{{ $issue->currentAssignment?->staff->name ?? 'Not assigned' }}</td>
                        @if (auth()->user()->isAdmin())
                            <td class="row-actions">
                                @can('delete', $issue)
                                    <form method="POST" action="{{ route('issues.destroy', $issue) }}"
                                          onsubmit="return confirm('Delete issue #{{ $issue->id }} permanently? It will be removed for the admin, staff and student, and cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button button-danger button-small">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $issues->links('pagination::simple-default') }}
    @endif

    @if ($resolved->isNotEmpty())
        <section class="board-section">
            <h2>Resolved · feedback</h2>
            <p class="muted">Rate how well each of your resolved issues was fixed and leave a comment. You can do this once per issue.</p>
            <ul class="board">
                @foreach ($resolved as $issue)
                    <li class="board-item board-resolved">
                        <div class="board-body">
                            <div class="board-title"><a href="{{ route('issues.show', $issue) }}">#{{ $issue->id }} {{ $issue->title }}</a></div>
                            <div class="board-meta">
                                @include('partials.status', ['status' => $issue->status])
                                <span class="muted">{{ $issue->location_details }} · resolved {{ $issue->updated_at->diffForHumans() }}</span>
                            </div>
                            @include('issues._feedback', ['formKey' => 'mine'])
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
