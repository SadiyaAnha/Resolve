{{-- Feature 19: the report overlay. One per page; public/js/overlays.js points it at the right post or comment. --}}
<dialog id="report-dialog" class="overlay" aria-labelledby="report-dialog-title"
        @if ($errors->hasAny(['title', 'description'])) data-reopen="{{ old('overlay_key') }}" @endif>
    <form method="POST" action="" class="form">
        @csrf
        <input type="hidden" name="overlay_key" value="{{ old('overlay_key') }}">

        <h2 id="report-dialog-title">Report this <span data-overlay-what>post</span></h2>
        <p class="muted">Tell the admins what is wrong. Only they can see your report.</p>

        <label for="report-title">Title of the problem</label>
        <input id="report-title" name="title" type="text" maxlength="120" required value="{{ old('title') }}">
        @error('title') <p class="field-error">{{ $message }}</p> @enderror

        <label for="report-description">Describe the problem in detail</label>
        <textarea id="report-description" name="description" rows="5" maxlength="1000" required>{{ old('description') }}</textarea>
        @error('description') <p class="field-error">{{ $message }}</p> @enderror

        <div class="form-actions">
            <button type="submit" class="button button-report">Submit</button>
            <button type="button" class="button button-quiet" data-overlay-close>Cancel</button>
        </div>
    </form>
</dialog>
