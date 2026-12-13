<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Feature 3: the admin's decision on a newly posted issue. */
class IssueApprovalService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function approve(Issue $issue, User $admin): void
    {
        DB::transaction(function () use ($issue, $admin) {
            $this->markReviewed($issue, Issue::APPROVAL_APPROVED, $admin, null);
            $this->notifications->issueApproved($issue);
        });
    }

    public function reject(Issue $issue, User $admin, string $note): void
    {
        DB::transaction(function () use ($issue, $admin, $note) {
            $this->markReviewed($issue, Issue::APPROVAL_REJECTED, $admin, $note);
            $this->notifications->issueRejected($issue);
        });
    }

    private function markReviewed(Issue $issue, string $decision, User $admin, ?string $note): void
    {
        $issue->approval_status = $decision;
        $issue->reviewed_by = $admin->id;
        $issue->review_note = $note;
        $issue->reviewed_at = now();
        $issue->save();
    }
}