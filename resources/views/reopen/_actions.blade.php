{{-- Feature 12: the sidebar boxes. The reporter's request form, the admin's review form, or a "waiting" note. Needs $issue with reopenRequests loaded. --}}
@php($pending = $issue->reopenRequests->firstWhere('status', \App\Models\ReopenRequest::STATUS_PENDING))

@can('requestReopen', $issue)
    <section class="block action">
        <h2>Still not fixed?</h2>
        <p class="muted">If the problem is still there, ask an admin to reopen this issue.</p>
        <form method="POST" action="{{ route('issues.reopen.store', $issue) }}" class="form">
            @csrf
            <label for="reason">What is still wrong?</label>
            <textarea id="reason" name="reason" rows="3" maxlength="400" required>{{ old('reason') }}</textarea>
            @error('reason') <p class="field-error">{{ $message }}</p> @enderror
            <button type="submit" class="button">Request reopen</button>
        </form>
    </section>
@endcan

@if ($pending)
    @can('review', $pending)
        <section class="block action">
            <h2>Reopen request</h2>
            <p><strong>{{ $pending->requester->name }}</strong> says this is still unresolved.</p>
            <p><strong>Reason given:</strong> {{ $pending->reason }}</p>
            <form method="POST" action="{{ route('reopen-requests.approve', $pending) }}" class="form">
                @csrf
                <label for="review_note">Note (required if you reject)</label>
                <textarea id="review_note" name="review_note" rows="3" maxlength="500">{{ old('review_note') }}</textarea>
                @error('review_note') <p class="field-error">{{ $message }}</p> @enderror
                <button type="submit" class="button button-success">Approve and reopen</button>
                <button type="submit" class="button button-danger"
                        formaction="{{ route('reopen-requests.reject', $pending) }}">Reject</button>
            </form>
        </section>
    @elseif (auth()->id() === $issue->student_id)
        <section class="block action">
            <h2>Reopen request</h2>
            <p class="muted">Your request was sent. An admin will review your request.</p>
        </section>
    @endcan
@endif