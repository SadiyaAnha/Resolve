{{-- The student's saved drafts. Clicking a title blurs it and shows its two actions on top. --}}
<aside class="drafts" aria-labelledby="drafts-heading">
    <h2 id="drafts-heading">Drafts</h2>

    @forelse ($drafts as $item)
        <details class="draft" name="draft">
            <summary><span class="draft-title">{{ $item->heading() }}</span></summary>
            <div class="draft-actions">
                <a class="button" href="{{ route('issues.create', ['draft' => $item->id]) }}">Continue writing</a>
                <form method="POST" action="{{ route('issues.drafts.destroy', $item->id) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="button button-danger">Delete</button>
                </form>
            </div>
        </details>
    @empty
        <p class="muted">No drafts saved.</p>
    @endforelse
</aside>
