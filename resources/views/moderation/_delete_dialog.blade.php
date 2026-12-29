{{-- Feature 19: the admin's delete overlay. One per page; public/js/overlays.js points it at the right post or comment. --}}
<dialog id="delete-dialog" class="overlay" aria-labelledby="delete-dialog-title"
        @error('reason') data-reopen="{{ old('overlay_key') }}" @enderror>
    <form method="POST" action="" class="form">
        @csrf
        @method('DELETE')
        <input type="hidden" name="overlay_key" value="{{ old('overlay_key') }}">

        <h2 id="delete-dialog-title">Delete this <span data-overlay-what>post</span></h2>
        <p class="muted">This removes it and everything under it for everyone, and cannot be undone. The author will see your reason.</p>

        <label for="delete-reason">Reason</label>
        <textarea id="delete-reason" name="reason" rows="4" maxlength="180" required>{{ old('reason') }}</textarea>
        @error('reason') <p class="field-error">{{ $message }}</p> @enderror

        <div class="form-actions">
            <button type="submit" class="button button-danger">Delete</button>
            <button type="button" class="button button-quiet" data-overlay-close>Cancel</button>
        </div>
    </form>
</dialog>
