{{-- Feature 12: every reopen request on this issue, newest first. Needs $issue with reopenRequests.requester and reopenRequests.reviewer loaded. --}}
@if ($issue->reopenRequests->isNotEmpty())
    <section class="block">
        <h2>Reopen requests</h2>
        <ul class="history">
            @foreach ($issue->reopenRequests as $reopen)
                <li>
                    <strong>{{ $reopen->status }}</strong>
                    <span class="muted">{{ $reopen->requester->name }}, {{ $reopen->created_at->format('j M Y, g:i a') }}</span>
                    <div>Reason: {{ $reopen->reason }}</div>
                    @if ($reopen->reviewed_at)
                        <div class="muted">
                            {{ $reopen->status }} by {{ $reopen->reviewer->name }}, {{ $reopen->reviewed_at->format('j M Y, g:i a') }}
                        </div>
                        @if ($reopen->review_note)
                            <div>Admin note: {{ $reopen->review_note }}</div>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif