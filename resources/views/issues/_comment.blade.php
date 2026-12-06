{{-- One comment (or reply). Needs $comment, $issue, $likedIds, $canDiscuss. --}}
@php($author = $comment->author)
@php($isAssignedStaff = $author->isStaff() && $issue->isAssignedTo($author))
<article class="comment" id="comment-{{ $comment->id }}">
    <div class="avatar" aria-hidden="true">{{ strtoupper(mb_substr($author->name, 0, 1)) }}</div>
    <div class="comment-main">
        <header class="comment-head">
            <strong>{{ $author->name }}</strong>
            @if ($isAssignedStaff)
                <span class="tag tag-staff">Assigned staff</span>
            @elseif ($author->id === $issue->student_id)
                <span class="tag tag-reporter">Reporter</span>
            @else
                <span class="tag">{{ ucfirst($author->role->role_name) }}</span>
            @endif
            <span class="muted">{{ $comment->created_at->diffForHumans() }}</span>
        </header>
        <p class="comment-body">{{ $comment->body }}</p>

        <div class="comment-actions">
            @php($liked = in_array($comment->id, $likedIds, true))
            @if ($canDiscuss)
                <form method="POST" action="{{ route('comments.like', $comment) }}">
                    @csrf
                    <button type="submit" @class(['like', 'liked' => $liked]) aria-pressed="{{ $liked ? 'true' : 'false' }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.7 4.5c2.1 0 3.6 1.1 4.3 2.4.7-1.3 2.2-2.4 4.3-2.4 3.7 0 5.8 3.9 4.3 7.3C19.5 16.4 12 21 12 21z"/></svg>
                        {{ $liked ? 'Liked' : 'Like' }} · {{ $comment->likes_count }}
                    </button>
                </form>
                <details class="reply">
                    <summary>Reply</summary>
                    <form method="POST" action="{{ route('issues.comments.store', $issue) }}" class="form comment-form">
                        @csrf
                        <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                        <label class="visually-hidden" for="reply-{{ $comment->id }}">Reply to {{ $author->name }}</label>
                        <textarea id="reply-{{ $comment->id }}" name="body" rows="2" maxlength="1000" required placeholder="Reply to {{ $author->name }}…"></textarea>
                        <button type="submit" class="button button-small">Post reply</button>
                    </form>
                </details>
            @else
                <span class="like like-static">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.7 4.5c2.1 0 3.6 1.1 4.3 2.4.7-1.3 2.2-2.4 4.3-2.4 3.7 0 5.8 3.9 4.3 7.3C19.5 16.4 12 21 12 21z"/></svg>
                    {{ $comment->likes_count }}
                </span>
            @endif
            @if ($comment->user_id === auth()->id())
                <form method="POST" action="{{ route('comments.destroy', $comment) }}" class="comment-delete"
                      onsubmit="return confirm('Delete your comment{{ $comment->parent_id ? '' : ' and its replies' }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="link-delete">Delete</button>
                </form>
            @endif
        </div>

        @if ($comment->relationLoaded('replies') && $comment->replies->isNotEmpty())
            <div class="replies">
                @foreach ($comment->replies as $reply)
                    @include('issues._comment', ['comment' => $reply])
                @endforeach
            </div>
        @endif
    </div>
</article>
