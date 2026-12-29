@extends('layouts.app')

@section('title', "Issue #{$issue->id}")

@section('content')
    <div class="page-head">
        <div class="title-with-vote">
            @if ($issue->isApproved())
                @include('partials.vote', ['issue' => $issue, 'voted' => $voted])
            @endif
            <h1>#{{ $issue->id }} {{ $issue->title }}</h1>
        </div>
        @if(!$issue->isHidden())
        @can('delete', $issue)
            <form method="POST" action="{{ route('issues.destroy', $issue) }}"
                  onsubmit="return confirm('Delete issue #{{ $issue->id }} permanently? This removes it for every student and staff member and cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="button button-danger">Delete issue</button>
            </form>
        @endcan
        @endif
    </div>

    @include('approval._banner', ['issue' => $issue])
    @include('moderation._hidden_banner', ['issue' => $issue])

    @unless ($issue->isRejected() || $issue->isHidden())
        @php($currentStep = array_search($issue->status, \App\Models\Issue::STATUSES, true))
        <ol class="track" aria-label="Issue progress">
            @foreach (\App\Models\Issue::STATUSES as $step => $status)
                <li @class(['done' => $step < $currentStep, 'current' => $step === $currentStep])
                    @if ($step === $currentStep) aria-current="step" @endif>
                    {{ $status }}
                </li>
            @endforeach
        </ol>
    @endunless

    <div @class(['columns', 'is-hidden-content' => $issue->isHidden()])>
        <div>
            <section class="block">
                <h2>Details</h2>
                <dl class="facts">
                    <dt>Location</dt><dd>{{ $issue->locationBreadcrumb() }}</dd>
                    <dt>Priority</dt><dd>@if ($priorityRank) #{{ $priorityRank }} <span class="muted">({{ $issue->votes_count }} {{ \Illuminate\Support\Str::plural('vote', $issue->votes_count) }})</span> @elseif ($issue->isRejected() || $issue->isHidden() || $issue->isResolved()) <span class="muted">Not ranked</span> @else <span class="muted">Ranked once approved</span> @endif</dd>
                    <dt>Category</dt><dd>{{ $issue->category_text ?: 'Not given' }}</dd>
                    <dt>Reported by</dt><dd>{{ $issue->student->name }}</dd>
                    <dt>Assigned to</dt><dd>{{ $issue->currentAssignment?->staff->name ?? 'Not assigned' }}</dd>
                </dl>
                <p class="description">{{ $issue->description }}</p>
                @if ($issue->isApproved() && ! $issue->isHidden() && ! $issue->isResolved())
                    <p class="discussion-cta"><a class="discussion-link" href="{{ route('issues.discussion', $issue) }}">Open the discussion</a></p>
                @endif
            </section>

            @if (!$issue->isHidden() && !$issue->isRejected() && $issue->status !== \App\Models\Issue::STATUS_RESOLVED)
                <section class="block action"><h2>SLA deadlines</h2>
                    @foreach (['Response'=>'response_due_at','Resolution'=>'resolution_due_at'] as $label=>$field)
                        @php($due=$issue->{$field})
                        <p><strong>{{ $label }}:</strong> @if($due) @if($label==='Response' && $issue->first_responded_at) Responded {{ $issue->first_responded_at->diffForHumans() }} @elseif($due->isPast()) <span class="tag tag-hidden">Overdue by {{ $due->diffForHumans(now(), ['parts'=>2]) }}</span> @else {{ $due->diffForHumans() }} remaining @endif @else Not configured @endif</p>
                    @endforeach
                    @if(auth()->user()->isAdmin() || auth()->user()->isStaff())
                        <h3>Escalation audit</h3><ul>@forelse($issue->slaEscalations as $entry)<li>{{ ucfirst($entry->deadline_type) }} · level {{ $entry->level }} · {{ $entry->notified_at->format('j M Y, g:i a') }}</li>@empty<li class="muted">No escalations.</li>@endforelse</ul>
                    @endif
                </section>
            @endif
            @include('approval._similar', ['issue' => $issue, 'similarIssues' => $similarIssues])

            @if ($issue->resolutionReport)
                @php($report = $issue->resolutionReport)
                <section class="block report">
                    <h2>Completion report</h2>
                    <p class="muted">Submitted by {{ $report->staff->name }}, {{ $report->created_at->format('j M Y, g:i a') }}</p>
                    <dl class="report-fields">
                        <dt>Problem</dt><dd>{{ $report->problem }}</dd>
                        <dt>Cause</dt><dd>{{ $report->cause }}</dd>
                        <dt>Action taken</dt><dd>{{ $report->action_taken }}</dd>
                    </dl>
                    <ul class="checks">
                        <li>I confirmed the issue is actually resolved</li>
                        <li>I tested the fix</li>
                        <li>I attached evidence</li>
                        <li>No further action needed from another department</li>
                    </ul>
                    <a href="{{ route('issues.evidence', $issue) }}" target="_blank" rel="noopener" class="evidence">
                        <img src="{{ route('issues.evidence', $issue) }}" alt="Evidence photo for issue #{{ $issue->id }}">
                    </a>

                    @can('verify', $issue)
                        <div class="verify-form">
                            <form method="POST" action="{{ route('issues.verify', $issue) }}">
                                @csrf
                                <button type="submit" class="button button-success">Verify and resolve</button>
                            </form>
                            <form method="POST" action="{{ route('issues.report.reject', $issue) }}"
                                  onsubmit="return confirm('Mark as not completed? The staff report will be removed and the issue goes back to In Progress.');">
                                @csrf
                                <button type="submit" class="button button-danger">Not completed</button>
                            </form>
                        </div>
                    @endcan
                </section>
            @endif

            @include('reopen._history', ['issue' => $issue])

            @if ($issue->isResolved())
                <section class="block">
                    <h2>Feedback</h2>
                    @include('issues._feedback', ['formKey' => 'show'])
                </section>
            @endif

            <section class="block">
                <h2>History</h2>
                <ul class="history">
                    @foreach ($issue->statusHistories as $entry)
                        <li>
                            <strong>{{ $entry->new_status }}</strong>
                            <span class="muted">{{ $entry->changedBy->name }}, {{ $entry->created_at->format('j M Y, g:i a') }}</span>
                            @if ($entry->note)
                                <div>{{ $entry->note }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <aside>
            @include('approval._review', ['issue' => $issue])
            @can('assign', $issue)
                <section class="block action">
                    <h2>{{ $issue->currentAssignment ? 'Reassign' : 'Assign' }}</h2>
                    <form method="POST" action="{{ route('issues.assignment.store', $issue) }}" class="form">
                        @csrf
                        <label for="staff_id">Staff member</label>
                        <select id="staff_id" name="staff_id">
                            <option value="">Choose</option>
                            <!-- @foreach ($staffMembers as $staff)
                                <option value="{{ $staff->id }}" @selected(old('staff_id') == $staff->id)>{{ $staff->name }}</option>
                            @endforeach -->
                            @include('workload._assign_options')
                        </select>
                        @error('staff_id') <p class="field-error">{{ $message }}</p> @enderror
                        <button type="submit" class="button">{{ $issue->currentAssignment ? 'Reassign issue' : 'Assign issue' }}</button>
                    </form>
                </section>
            @endcan

            @can('submitReport', $issue)
                <section class="block action">
                    <h2>Submit completion report</h2>
                    <p class="muted">Prove the work is done. Every field is required.</p>
                    <form method="POST" action="{{ route('issues.report.store', $issue) }}" class="form" enctype="multipart/form-data" id="report-form">
                        @csrf
                        <label for="problem">Problem</label>
                        <textarea id="problem" name="problem" rows="2" maxlength="1000" required>{{ old('problem') }}</textarea>
                        @error('problem') <p class="field-error">{{ $message }}</p> @enderror

                        <label for="cause">Cause</label>
                        <textarea id="cause" name="cause" rows="2" maxlength="1000" required>{{ old('cause') }}</textarea>
                        @error('cause') <p class="field-error">{{ $message }}</p> @enderror

                        <label for="action_taken">Action taken</label>
                        <textarea id="action_taken" name="action_taken" rows="2" maxlength="1000" required>{{ old('action_taken') }}</textarea>
                        @error('action_taken') <p class="field-error">{{ $message }}</p> @enderror

                        <fieldset class="checklist">
                            <legend>Confirm</legend>
                            @foreach ([
                                'confirm_resolved' => 'I confirmed the issue is actually resolved',
                                'confirm_tested' => 'I tested the fix (e.g., Wi-Fi connects now)',
                                'confirm_evidence' => 'I attached evidence',
                                'confirm_no_further_action' => 'No further action needed from another department',
                            ] as $name => $text)
                                <label class="check">
                                    <input type="checkbox" name="{{ $name }}" value="1" required @checked(old($name))>
                                    <span>{{ $text }}</span>
                                </label>
                                @error($name) <p class="field-error">{{ $message }}</p> @enderror
                            @endforeach
                        </fieldset>

                        <label for="evidence">Evidence picture</label>
                        <input id="evidence" name="evidence" type="file" accept="image/jpeg,image/png,image/webp" required>
                        @error('evidence') <p class="field-error">{{ $message }}</p> @enderror

                        <button type="submit" class="button button-submit" id="report-submit" disabled>Submit for verification</button>
                    </form>
                </section>
                <script>
                    (function () {
                        var form = document.getElementById('report-form');
                        var button = document.getElementById('report-submit');
                        function check() {
                            var ready = Array.prototype.every.call(form.querySelectorAll('[required]'), function (field) {
                                if (field.type === 'checkbox') return field.checked;
                                if (field.type === 'file') return field.files.length > 0;
                                return field.value.trim() !== '';
                            });
                            button.disabled = !ready;
                        }
                        form.addEventListener('input', check);
                        form.addEventListener('change', check);
                        check();
                    })();
                </script>
            @elsecan('updateStatus', $issue)
                <section class="block action">
                    <h2>Update status</h2>
                    @error('status') <p class="field-error">{{ $message }}</p> @enderror

                    @forelse ($nextStatuses as $nextStatus)
                        <form method="POST" action="{{ route('issues.status.update', $issue) }}" class="form">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $nextStatus }}">
                            <label for="note-{{ $loop->index }}">Note (optional)</label>
                            <textarea id="note-{{ $loop->index }}" name="note" rows="3" maxlength="500">{{ old('note') }}</textarea>
                            @error('note') <p class="field-error">{{ $message }}</p> @enderror
                            <button type="submit" class="button">Move to {{ $nextStatus }}</button>
                        </form>
                    @empty
                        <p class="muted">
                            @if (! $issue->currentAssignment)
                                Assign a staff member first.
                            @elseif ($issue->status === \App\Models\Issue::STATUS_IN_PROGRESS)
                                Waiting for {{ $issue->currentAssignment->staff->name }} to submit the completion report.
                            @elseif ($issue->status === \App\Models\Issue::STATUS_VERIFICATION)
                                @if (auth()->user()->isAdmin())
                                    Review the completion report and press <strong>Verify and resolve</strong>.
                                @else
                                    Your report was sent. An admin will verify it.
                                @endif
                            @else
                                This issue is resolved.
                            @endif
                        </p>
                    @endforelse
                </section>
            @endcan
                @include('reopen._actions', ['issue' => $issue])
        </aside>
    </div>
@endsection
