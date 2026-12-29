{{-- Features 17 and 19: the red report button. It opens the report overlay (moderation._report_dialog).
     Needs $reportUrl, $what ('post' or 'comment'), $key and $alreadyReported. --}}
@if ($alreadyReported)
    <span class="tag">Reported</span>
@else
    <button type="button" class="button button-report button-small" title="Report this {{ $what }}"
            data-overlay="report-dialog" data-action="{{ $reportUrl }}" data-what="{{ $what }}" data-key="{{ $key }}">
        <span aria-hidden="true">⚠</span> Report
    </button>
@endif
