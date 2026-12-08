<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\ReopenRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Feature 12: the business rules for asking to reopen an issue and for reviewing that request. */
class ReopenService
{
    public function __construct(
        private IssueStatusService $statuses,
        private NotificationService $notifications,
    ) {
    }

    /** The reporter asks for a Resolved issue to be reopened. The admins are notified. */
    public function request(Issue $issue, User $student, string $reason): ReopenRequest
    {
        return DB::transaction(function () use ($issue, $student, $reason) {
            $reopenRequest = $issue->reopenRequests()->create([
                'requested_by' => $student->id,
                'reason' => $reason,
            ]);

            $this->notifications->reopenRequested($issue, $student);

            return $reopenRequest;
        });
    }

    /** The admin approves: the request is closed out and the issue goes back to In Progress. */
    public function approve(ReopenRequest $reopenRequest, User $admin, ?string $note): void
    {
        DB::transaction(function () use ($reopenRequest, $admin, $note) {
            $this->markReviewed($reopenRequest, ReopenRequest::STATUS_APPROVED, $admin, $note);

            $issue = $reopenRequest->issue;

            // notify: false, because reopenApproved() sends more specific messages than the generic one.
            $this->statuses->changeStatus(
                $issue,
                $admin,
                Issue::STATUS_IN_PROGRESS,
                "Reopened after the reporter's request: {$reopenRequest->reason}",
                notify: false
            );

            $this->notifications->reopenApproved($issue, $reopenRequest);
        });
    }

    /** The admin rejects: the issue stays Resolved and the reason is recorded. */
    public function reject(ReopenRequest $reopenRequest, User $admin, string $note): void
    {
        DB::transaction(function () use ($reopenRequest, $admin, $note) {
            $this->markReviewed($reopenRequest, ReopenRequest::STATUS_REJECTED, $admin, $note);

            $this->notifications->reopenRejected($reopenRequest->issue, $reopenRequest);
        });
    }

    private function markReviewed(ReopenRequest $reopenRequest, string $decision, User $admin, ?string $note): void
    {
        $reopenRequest->status = $decision;
        $reopenRequest->reviewed_by = $admin->id;
        $reopenRequest->review_note = $note;
        $reopenRequest->reviewed_at = now();
        $reopenRequest->save();
    }
}