<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class IssueAssignmentService
{
    public function __construct(private NotificationService $notifications, private SlaService $sla)
    {
    }

    public function assign(Issue $issue, User $staff, User $admin): void
    {
        DB::transaction(function () use ($issue, $staff, $admin) {
            $previousStaff = $issue->currentAssignment?->staff;

            $this->sla->markFirstResponse($issue);
            $issue->assignments()->create([
                'staff_id' => $staff->id,
                'assigned_by' => $admin->id,
                'assigned_at' => now(),
            ]);

            // Forget the cached relation so later code sees the new assignment.
            $issue->unsetRelation('currentAssignment');

            $this->notifications->issueAssigned($issue, $staff, $previousStaff);
        });
    }
}
