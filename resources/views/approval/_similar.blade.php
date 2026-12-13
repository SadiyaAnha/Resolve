{{-- Feature 3: what the admin sees on a pending issue. Needs $issue and $similarIssues. --}}
@if ($issue->isPendingApproval() && auth()->user()->isAdmin())
    <section class="block">
        <h2>Possibly similar issues</h2>

        @if ($similarIssues->isEmpty())
            <p class="muted">No similar issues were found by keywords.</p>
        @else
            <p class="muted">Matched by shared keywords, including other posts still waiting for approval. Open one to compare before you decide.</p>
            <ul class="history">
                @foreach ($similarIssues as $match)
                    <li>
                        <a href="{{ route('issues.show', $match) }}">#{{ $match->id }} {{ $match->title }}</a>
                        @include('approval._badge', ['issue' => $match])
                        <div class="muted">{{ $match->location_details }} · ▲ {{ $match->votes_count }}</div>
                        <div class="muted">Shared keywords: {{ implode(', ', $match->shared_keywords) }}</div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif