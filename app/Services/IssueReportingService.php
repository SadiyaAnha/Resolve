<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class IssueReportingService
{
    public function __construct(private NotificationService $notifications, private SlaService $sla)
    {
    }

    /** Saves the issue, its first history row and its notifications together, and removes the draft it came from. */
    public function submit(User $student, array $data, ?int $draftId = null): Issue
    {
        return DB::transaction(function () use ($student, $data, $draftId) {
            if (!empty($data['room_id'])) {
                $room=\App\Models\Room::with('floor.building.campus')->findOrFail($data['room_id']);
                $data['location_details']=collect([$room->floor->building->campus->name,$room->floor->building->name,$room->floor->name,$room->name])->implode(' › ');
            }
            $issue = $student->submittedIssues()->create($data);
            $this->sla->assignDeadlines($issue);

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
