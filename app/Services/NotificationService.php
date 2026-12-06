<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationService
{
    public function issueSubmitted(Issue $issue): void
    {
        $this->send(
            collect([$issue->student]),
            $issue,
            "Your issue #{$issue->id} \"{$issue->title}\" was submitted."
        );

        $this->send(
            User::withRole(Role::ADMIN)->get(),
            $issue,
            "New issue #{$issue->id} \"{$issue->title}\" needs a staff member."
        );
    }

    public function issueAssigned(Issue $issue, User $staff, ?User $previousStaff): void
    {
        $this->send(collect([$staff]), $issue, "You were assigned issue #{$issue->id} \"{$issue->title}\".");

        $this->send(
            collect([$issue->student]),
            $issue,
            "{$staff->name} is now handling your issue #{$issue->id}."
        );

        if ($previousStaff !== null) {
            $this->send(
                collect([$previousStaff]),
                $issue,
                "Issue #{$issue->id} \"{$issue->title}\" was reassigned to {$staff->name}."
            );
        }
    }

    public function statusChanged(Issue $issue, User $changedBy, string $oldStatus, string $newStatus): void
    {
        $assignment = $issue->currentAssignment;

        // The reporter, the assigned staff member and the admin who assigned them,
        // minus whoever made this change.
        $recipients = collect([$issue->student, $assignment?->staff, $assignment?->assignedBy])
            ->filter()
            ->unique('id')
            ->reject(fn (User $user) => $user->id === $changedBy->id);

        $this->send($recipients, $issue, "Issue #{$issue->id} moved from {$oldStatus} to {$newStatus}.");
    }

    private function send(Collection $users, Issue $issue, string $message): void
    {
        foreach ($users as $user) {
            Notification::create([
                'user_id' => $user->id,
                'issue_id' => $issue->id,
                'message' => $message,
            ]);
        }
    }
}
