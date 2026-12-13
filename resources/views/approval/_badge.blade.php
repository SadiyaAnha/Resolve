{{-- Feature 3: the status pill, or "Pending approval" / "Rejected" while the issue is not approved. Needs $issue. --}}
@if ($issue->isApproved())
    @include('partials.status', ['status' => $issue->status])
@else
    @include('partials.status', ['status' => $issue->isRejected() ? 'Rejected' : 'Pending approval'])
@endif