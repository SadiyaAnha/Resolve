{{-- Feature 3: the admin's approve and reject boxes (sidebar). Needs $issue. --}}
@can('reviewApproval', $issue)
    <section class="block action">
        <h2>Approval</h2>
        <p class="muted">Check the similar issues, then approve or reject this one.</p>

        <form method="POST" action="{{ route('issues.approve', $issue) }}" class="form">
            @csrf
            <button type="submit" class="button button-success">Approve issue</button>
        </form>

        <form method="POST" action="{{ route('issues.reject', $issue) }}" class="form">
            @csrf
            <label for="review_note">Reason for rejecting</label>
            <textarea id="review_note" name="review_note" rows="3" maxlength="500" required>{{ old('review_note') }}</textarea>
            @error('review_note') <p class="field-error">{{ $message }}</p> @enderror
            <button type="submit" class="button button-danger">Reject issue</button>
        </form>
    </section>
@endcan
