{{-- Ratings and reporter comment for a resolved issue. Needs $issue with feedback.user loaded. --}}
@php
    $me = auth()->user();
    $mine = $issue->feedback->firstWhere('user_id', $me->id);
    $reporterFeedback = $issue->feedback->firstWhere('user_id', $issue->student_id);
    $isReporter = $issue->student_id === $me->id;
    $avg = $issue->feedback->avg('rating');
    $formId = 'feedback-'.$issue->id.'-'.($formKey ?? 'x');
@endphp
<div class="feedback">
    <div class="feedback-summary">
        @if ($issue->feedback->isNotEmpty())
            <span class="stars" aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<span @class(['on' => $i <= round($avg)])>★</span>@endfor</span>
            <strong>{{ number_format($avg, 1) }}</strong>
            <span class="muted">· {{ $issue->feedback->count() }} {{ \Illuminate\Support\Str::plural('rating', $issue->feedback->count()) }}</span>
        @else
            <span class="muted">No ratings yet.</span>
        @endif
    </div>

    @if ($reporterFeedback?->comment)
        <blockquote class="feedback-comment">
            “{{ $reporterFeedback->comment }}”
            <footer class="muted">— {{ $reporterFeedback->user->name }} (reporter)</footer>
        </blockquote>
    @endif

    @if ($mine)
        <p class="muted">You rated this {{ $mine->rating }} / 5.</p>
    @elseif ($me->can('rate', $issue))
        <form method="POST" action="{{ route('issues.feedback.store', $issue) }}" class="form feedback-form">
            @csrf
            <fieldset class="star-input">
                <legend>{{ $isReporter ? 'How satisfied are you with the fix?' : 'Rate this resolution' }}</legend>
                <div class="star-row">
                @for ($i = 5; $i >= 1; $i--)
                    <input type="radio" id="{{ $formId }}-{{ $i }}" name="rating" value="{{ $i }}" required>
                    <label for="{{ $formId }}-{{ $i }}" title="{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}">★</label>
                @endfor
                </div>
            </fieldset>
            @if ($isReporter)
                <label for="{{ $formId }}-comment">Comment (optional)</label>
                <textarea id="{{ $formId }}-comment" name="comment" rows="2" maxlength="1000"></textarea>
            @endif
            @error('rating') <p class="field-error">{{ $message }}</p> @enderror
            <button type="submit" class="button button-small">Submit feedback</button>
        </form>
    @endif
</div>
