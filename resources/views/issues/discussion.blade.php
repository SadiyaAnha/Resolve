@extends('layouts.app')

@section('title', "Discussion · Issue #{$issue->id}")

@section('content')
    <p class="back"><a href="{{ route('issues.board') }}">← All issues</a></p>

    @include('moderation._hidden_banner', ['issue' => $issue])

    <div @class(['block', 'discussion-issue', 'is-hidden-content' => $issue->isHidden()])>
        <div class="board-title">
            @can('view', $issue)
                <a href="{{ route('issues.show', $issue) }}">#{{ $issue->id }} {{ $issue->title }}</a>
            @else
                <span>#{{ $issue->id }} {{ $issue->title }}</span>
            @endcan
        </div>
        @can('directDelete', $issue)
        @include('moderation._admin_menu', [
            'deleteUrl' => route('moderation.posts.destroy', $issue),
            'what' => 'post',
            'key' => 'post-'.$issue->id,
        ])
    @endcan
        <p class="board-text">{{ $issue->description }}</p>
        <div class="board-meta">
            @include('partials.status', ['status' => $issue->status])
            <span class="muted">{{ $issue->locationBreadcrumb() }} · reported by @include('profile._link', ['person' => $issue->student])</span>
            <span class="muted">· @if ($issue->currentAssignment) Assigned to @include('profile._link', ['person' => $issue->currentAssignment->staff]) @else Not assigned yet @endif</span>
        </div>

        {{-- Feature 17: report this post. --}}
        @if ($canReport && $issue->student_id !== auth()->id())
            <div class="post-report">
                @include('moderation._report_button', [
                    'reportUrl' => route('issues.flag.store', $issue),
                    'what' => 'post',
                    'key' => 'post-'.$issue->id,
                    'alreadyReported' => $issueReported,
                ])
            </div>
        @endif
    </div>

    <section class="block">
        <h2>Discussion <span class="muted">· {{ $total }} {{ \Illuminate\Support\Str::plural('comment', $total) }}</span></h2>

        @if ($canDiscuss)
            <form method="POST" action="{{ route('issues.comments.store', $issue) }}" class="form comment-form new-comment">
                @csrf
                <label for="body">Add a comment</label>
                <textarea id="body" name="body" rows="3" maxlength="1000" required placeholder="Share an update or ask a question…">{{ old('body') }}</textarea>
                @error('body') <p class="field-error">{{ $message }}</p> @enderror
                @error('parent_id') <p class="field-error">{{ $message }}</p> @enderror
                <button type="submit" class="button">Post</button>
            </form>
        @else
            <p class="notice notice-warning">
                @if (auth()->user()->isStaff())
                    Only the staff member assigned to this issue can take part in its discussion. You can read it.
                @else
                    Students and the assigned staff member take part here. You can read the discussion.
                @endif
            </p>
        @endif

        @forelse ($comments as $comment)
            @include('issues._comment')
        @empty
            <p class="muted">No comments yet.{{ $canDiscuss ? ' Start the discussion.' : '' }}</p>
        @endforelse
        @if(($orphanedHiddenComments ?? collect())->isNotEmpty())
            <h3>Your hidden replies</h3>
            @foreach($orphanedHiddenComments as $comment)
                @include('issues._comment', ['comment'=>$comment])
            @endforeach
        @endif
    </section>

    @includeWhen($canReport, 'moderation._report_dialog')
    @includeWhen(auth()->user()->isAdmin(), 'moderation._delete_dialog')
@endsection