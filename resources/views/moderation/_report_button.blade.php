{{-- Feature 17: the red report button. Needs $reportUrl, $what ('post' or 'comment') and $alreadyReported. --}}
@if ($alreadyReported)
    <span class="tag">Reported</span>
@else
    <form method="POST" action="{{ $reportUrl }}" class="report-form"
          onsubmit="return confirm('Report this {{ $what }} to the admins?');">
        @csrf
        <button type="submit" class="button button-report button-small" title="Report this {{ $what }}">
            <span aria-hidden="true">⚠</span> Report
        </button>
    </form>
@endif