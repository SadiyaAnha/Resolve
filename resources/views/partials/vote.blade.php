{{-- Upvote ("me too"): a round arrow button with the vote count below it. Needs $issue (with votes_count) and $voted. --}}
<div class="vote-box">
    @can('upvote', $issue)
        <form method="POST" action="{{ route('issues.vote', $issue) }}" class="vote-form">
            @csrf
            <button type="submit" @class(['vote', 'voted' => $voted])
                    aria-pressed="{{ $voted ? 'true' : 'false' }}"
                    aria-label="{{ $voted ? 'Remove your vote' : 'Upvote: this affects me too' }}"
                    title="{{ $voted ? 'Remove your vote' : 'Me too: upvote this issue' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l8 9h-5v7H9v-7H4z"/></svg>
            </button>
        </form>
    @else
        <span class="vote vote-static"
              title="{{ auth()->user()->isStudent() ? 'You cannot upvote your own issue' : 'Only students can upvote' }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l8 9h-5v7H9v-7H4z"/></svg>
        </span>
    @endcan
    <span class="vote-count">{{ $issue->votes_count }} <span class="visually-hidden">{{ \Illuminate\Support\Str::plural('vote', $issue->votes_count) }}</span></span>
</div>
