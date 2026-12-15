{{-- Feature 17: the "Hidden" tag and reason at the top of a hidden post. Needs $issue. --}}
@if ($issue->isHidden())
    <div class="notice notice-hidden">
        <h2 class="notice-title"><span class="tag tag-hidden">Hidden</span> This post is hidden from students and staff</h2>
        <p><strong>Reason:</strong> {{ $issue->hidden_reason }}</p>
        <p class="muted">Hidden by {{ $issue->hiddenBy?->name ?? 'an admin' }} on {{ $issue->hidden_at->format('j M Y, g:i a') }}.</p>
    </div>
@endif