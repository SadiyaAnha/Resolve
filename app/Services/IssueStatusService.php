<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class IssueStatusService
{
    public function __construct(private NotificationService $notifications, private SlaService $sla)
    {
    }

    // public function changeStatus(Issue $issue, User $changedBy, string $newStatus, ?string $note): void
    // {
    //     DB::transaction(function () use ($issue, $changedBy, $newStatus, $note) {
    //         $oldStatus = $issue->status;

    //         $issue->status = $newStatus;
    //         $issue->save();

    //         $issue->statusHistories()->create([
    //             'changed_by' => $changedBy->id,
    //             'old_status' => $oldStatus,
    //             'new_status' => $newStatus,
    //             'note' => $note,
    //         ]);

    //         $this->notifications->statusChanged($issue, $changedBy, $oldStatus, $newStatus);
    //     });
    // }

     public function changeStatus(Issue $issue, User $changedBy, string $newStatus, ?string $note, bool $notify = true): void
    {
        DB::transaction(function () use ($issue, $changedBy, $newStatus, $note, $notify) {
            $oldStatus = $issue->status;
            $this->sla->markFirstResponse($issue);

            $issue->status = $newStatus;
            $issue->save();

            $issue->statusHistories()->create([
                'changed_by' => $changedBy->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'note' => $note,
            ]);

            if ($notify) {
                $this->notifications->statusChanged($issue, $changedBy, $oldStatus, $newStatus);
            }
        });
    }
}
