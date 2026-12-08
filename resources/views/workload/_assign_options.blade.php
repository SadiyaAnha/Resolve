{{-- The <option> list for the Assign / Reassign dropdown. Needs $issue and $staffMembers (from WorkloadService). --}}
@foreach ($staffMembers as $staff)
    <option value="{{ $staff->id }}" @selected(old('staff_id') == $staff->id)>
        {{ $staff->name }} · {{ $staff->open_issues_count }} open
        @if ($staff->is_suggested) · suggested @endif
        @if ($issue->currentAssignment?->staff_id === $staff->id) · current @endif
    </option>
@endforeach