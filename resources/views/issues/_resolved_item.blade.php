{{-- A resolved issue on the All issues board: no voting or discussion, only ratings and the reporter's comment. --}}
<li class="board-item board-resolved">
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
            <span class="muted">{{ $issue->category_text ?: 'Uncategorized' }} · {{ $issue->location_details }}</span>
            <span class="muted">· {{ $issue->student->name }} · resolved {{ $issue->updated_at->diffForHumans() }}</span>
        </div>
        @include('issues._feedback', ['formKey' => 'board'])
    </div>

    @can('directDelete', $issue)
        @include('moderation._admin_menu', [
            'deleteUrl' => route('moderation.posts.destroy', $issue),
            'what' => 'post',
            'key' => 'post-'.$issue->id,
        ])
    @endcan
</li>
