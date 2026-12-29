@extends('layouts.app')

@section('title', "Report #{$report->id}")

@section('content')
    @php($what = $report->isAboutComment() ? 'comment' : 'post')
    @php($target = $report->target())

    <p class="back"><a href="{{ route('moderation.reports.index') }}">← Reports</a></p>

    <div class="page-head">
        <h1>Report #{{ $report->id }}</h1>
        @include('partials.status', ['status' => $report->status])
    </div>

    <div class="columns">
        <div>
            <section class="block">
                <h2>Report details</h2>
                <dl class="facts">
                    <dt>Reported by</dt><dd>@include('profile._link', ['person' => $report->reporter])</dd>
                    <dt>Their role</dt><dd>{{ ucfirst($report->reporter->role->role_name) }}</dd>
                    <dt>Reported</dt><dd>{{ $report->created_at->format('j M Y, g:i a') }}</dd>
                    <dt>About</dt><dd>A {{ $what }}</dd>
                </dl>
                <h3>What the reporter wrote</h3>
                @include('moderation._report_details', ['report' => $report])
            </section>

            <section class="block">
                @if ($report->isAboutComment())
                    <h2>Reported comment @if ($target->isHidden()) <span class="tag tag-hidden">Hidden</span> @endif</h2>
                    <p class="muted">By @include('profile._link', ['person' => $target->author]) ({{ ucfirst($target->author->role->role_name) }}), {{ $target->created_at->format('j M Y, g:i a') }}</p>
                    <p class="comment-body">{{ $target->body }}</p>
                @else
                    <h2>Reported post @if ($target->isHidden()) <span class="tag tag-hidden">Hidden</span> @endif</h2>
                    <p><strong>{{ $target->title }}</strong></p>
                    <p class="description">{{ $target->description }}</p>
                @endif

                <p class="discussion-cta">
                    <a class="discussion-link" href="{{ route('issues.discussion', $report->issue_id) }}{{ $report->isAboutComment() ? '#comment-'.$report->comment_id : '' }}">
                        Open the discussion (issue #{{ $report->issue_id }})
                    </a>
                </p>
            </section>
        </div>

        <aside>
            @if ($report->isPending())
                <section class="block action">
                    <h2>Response</h2>
                    <p class="muted">Write a reason, then choose what to do with this {{ $what }}.</p>

                    <form method="POST" action="{{ route('moderation.reports.hide', $report) }}" class="form">
                        @csrf
                        <label for="reason">Reason</label>
                        <textarea id="reason" name="reason" rows="4" maxlength="500" required>{{ old('reason') }}</textarea>
                        @error('reason') <p class="field-error">{{ $message }}</p> @enderror

                        <button type="submit" class="button button-danger">Hide {{ $what }}</button>
                        <button type="submit" class="button button-quiet"
                                formaction="{{ route('moderation.reports.ignore', $report) }}">Ignore report</button>
                    </form>
                </section>
            @else
                <section class="block">
                    <h2>Decision</h2>
                    <p><strong>{{ $report->status === \App\Models\ContentReport::STATUS_HIDDEN ? 'Hidden' : 'Ignored' }}</strong>
                        by {{ $report->reviewer?->name ?? 'an admin' }}, {{ $report->reviewed_at?->format('j M Y, g:i a') }}</p>
                    <p><strong>Reason:</strong> {{ $report->review_note }}</p>
                </section>
            @endif
        </aside>
    </div>
@endsection