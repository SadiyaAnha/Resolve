{{-- Feature 3: shown above the report form when the post looks like open issues. Needs $similar and $myVotes. --}}
@if ($similar->isNotEmpty())
    <section class="block">
        <h2>Is it one of these?</h2>
        <p class="muted">
            These open issues share keywords with yours. If one is the same problem, press "Same issue"
            instead of posting a duplicate. If yours is different, use "Submit anyway" below.
        </p>

        <ul class="history">
            @foreach ($similar as $match)
                <li>
                    <a href="{{ route('issues.discussion', $match) }}" target="_blank" rel="noopener">#{{ $match->id }} {{ $match->title }}</a>
                    @include('partials.status', ['status' => $match->status])
                    <div class="muted">{{ $match->location_details }} · ▲ {{ $match->votes_count }}</div>
                    <div class="muted">Shared keywords: {{ implode(', ', $match->shared_keywords) }}</div>

                    @if (in_array($match->id, $myVotes, true))
                        <span class="tag">You already voted for this</span>
                    @else
                        @can('upvote', $match)
                            <form method="POST" action="{{ route('issues.same.store', $match) }}">
                                @csrf
                                <button type="submit" class="button button-small">Same issue</button>
                            </form>
                        @endcan
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif