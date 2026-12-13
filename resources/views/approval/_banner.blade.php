{{-- Feature 3: tells the reporter and the admin where an issue stands in the approval step. Needs $issue with reviewer loaded. --}}
@if ($issue->isPendingApproval())
    <p class="notice notice-warning">
        @if (auth()->user()->isAdmin())
            This issue is waiting for your approval. It stays off the board until you approve it.
        @else
            Waiting for admin approval. Other students cannot see this issue until it is approved.
        @endif
    </p>
@elseif ($issue->isRejected())
    <div class="notice notice-rejected" role="alert">
        <h2 class="notice-title">{{ auth()->id() === $issue->student_id ? 'Your post was rejected' : 'This post was rejected' }}</h2>
        <p><strong>Reason:</strong> {{ $issue->review_note }}</p>
        <p class="muted">Rejected by {{ $issue->reviewer?->name ?? 'an admin' }} on {{ $issue->reviewed_at?->format('j M Y, g:i a') }}.</p>
    </div>
@endif