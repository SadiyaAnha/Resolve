<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class IssueReportingService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    /** Saves the issue, its first history row and its notifications together, and removes the draft it came from. */
    public function submit(User $student, array $data, ?int $draftId = null): Issue
    {
        return DB::transaction(function () use ($student, $data, $draftId) {
            $issue = $student->submittedIssues()->create($data);

            $issue->statusHistories()->create([
                'changed_by' => $student->id,
                'old_status' => null,
                'new_status' => Issue::STATUS_SUBMITTED,
                'note' => 'Issue submitted.',
            ]);

            $this->notifications->issueSubmitted($issue);

            if ($draftId) {
                $student->issueDrafts()->whereKey($draftId)->delete();
            }

            return $issue;
        });
    }
}
