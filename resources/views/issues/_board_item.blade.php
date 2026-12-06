{{-- One issue on the All issues board. Needs $issue, $myVotes, $ranks; $top marks the top 3. --}}
@php($priority = $ranks[$issue->id])
<li @class(['board-item', 'board-top' => $top ?? false, 'rank-'.$priority])>
    <div class="priority" title="Priority {{ $priority }} of {{ count($ranks) }}. Ranked by votes; earlier issues first on a tie.">
        <span class="priority-label">Priority</span>
        <span class="rank priority-rank">{{ $priority }}</span>
    </div>

    <div class="board-body">
        <div class="board-title">
            @can('view', $issue)
                <a href="{{ route('issues.show', $issue) }}">#{{ $issue->id }} {{ $issue->title }}</a>
            @else
                <span>#{{ $issue->id }} {{ $issue->title }}</span>
            @endcan
        </div>
        <p class="board-text">{{ \Illuminate\Support\Str::limit($issue->description, 140) }}</p>
        <div class="board-meta">
            @include('partials.status', ['status' => $issue->status])
            <span class="muted">{{ $issue->location_details }}</span>
            <span class="muted">· {{ $issue->student->name }} · {{ $issue->created_at->diffForHumans() }}</span>
        </div>
        <a class="discussion-link" href="{{ route('issues.discussion', $issue) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H9l-5 4V5a1 1 0 0 1 1-1z"/></svg>
            Discussion · {{ $issue->comments_count }}
        </a>
    </div>

    @include('partials.vote', ['issue' => $issue, 'voted' => in_array($issue->id, $myVotes, true)])
</li>
