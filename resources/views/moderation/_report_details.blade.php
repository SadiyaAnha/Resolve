{{-- Feature 19: what the reporter wrote in the overlay. Needs $report. Older reports have no title or description. --}}
@if ($report->title)
    <p><strong>{{ $report->title }}</strong></p>
    <p class="description">{{ $report->description }}</p>
@else
    <p class="muted">No details were given with this report.</p>
@endif
