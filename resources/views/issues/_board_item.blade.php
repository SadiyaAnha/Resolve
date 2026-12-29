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
            <span class="muted">{{ $issue->locationBreadcrumb() }}</span>
            <span class="muted">· {{ $issue->student->name }} · {{ $issue->created_at->diffForHumans() }}</span>
            @if($issue->status !== \App\Models\Issue::STATUS_RESOLVED && $issue->response_due_at && !$issue->isHidden())<span class="muted">Response SLA: {{ $issue->response_due_at->isPast() && !$issue->first_responded_at ? 'Overdue' : $issue->response_due_at->diffForHumans() }}</span>@endif
        </div>
        <a class="discussion-link" href="{{ route('issues.discussion', $issue) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H9l-5 4V5a1 1 0 0 1 1-1z"/></svg>
            Discussion · {{ $issue->comments_count }}
        </a>
    </div>

    @include('partials.vote', ['issue' => $issue, 'voted' => in_array($issue->id, $myVotes, true)])

    @can('directDelete', $issue)
        @include('moderation._admin_menu', [
            'deleteUrl' => route('moderation.posts.destroy', $issue),
            'what' => 'post',
            'key' => 'post-'.$issue->id,
        ])
    @endcan
</li>
