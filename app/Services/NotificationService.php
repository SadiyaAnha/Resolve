<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\ReopenRequest;
use App\Models\Issue;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use App\Models\ContentReport;
use Illuminate\Support\Str;

class NotificationService
{
    public function issueSubmitted(Issue $issue): void
    {
        $this->send(
            collect([$issue->student]),
            $issue,
            "Your issue #{$issue->id} \"{$issue->title}\" was submitted and is waiting for admin approval."
        );

        $this->send(
            User::withRole(Role::ADMIN)->get(),
            $issue,
            "New issue #{$issue->id} \"{$issue->title}\" needs your approval."
        );
    }

    // Feature 3: approval decisions. The notifications table keeps messages to 255 characters,
    // so a rejection reason is shortened here and shown in full on the issue page.
    public function issueApproved(Issue $issue): void
    {
        $this->send(
            collect([$issue->student]),
            $issue,
            "Your issue #{$issue->id} \"{$issue->title}\" was approved. It is now on the board and waiting for a staff member."
        );
    }

    public function issueRejected(Issue $issue): void
    {
        $reason = \Illuminate\Support\Str::limit($issue->review_note, 80);

        $this->send(
            collect([$issue->student]),
            $issue,
            "Your issue #{$issue->id} \"{$issue->title}\" was not approved: {$reason}"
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

        // Feature 12: reopen and review. The notifications table keeps messages to 255 characters,
    // so the long reason text stays on the issue page and only a short part goes in here.
    public function reopenRequested(Issue $issue, User $student): void
    {
        $this->send(
            User::withRole(Role::ADMIN)->get(),
            $issue,
            "{$student->name} asked to reopen issue #{$issue->id} \"{$issue->title}\". It needs your review."
        );
    }

    public function reopenApproved(Issue $issue, ReopenRequest $reopenRequest): void
    {
        $this->send(
            collect([$reopenRequest->requester]),
            $issue,
            "Your request to reopen issue #{$issue->id} \"{$issue->title}\" was approved. Work has started again."
        );

        $this->send(
            collect([$issue->currentAssignment?->staff])->filter(),
            $issue,
            "Issue #{$issue->id} \"{$issue->title}\" was reopened. The reporter says it is still unresolved."
        );
    }

    public function reopenRejected(Issue $issue, ReopenRequest $reopenRequest): void
    {
        $reason = \Illuminate\Support\Str::limit($reopenRequest->review_note, 60);

        $this->send(
            collect([$reopenRequest->requester]),
            $issue,
            "Your request to reopen issue #{$issue->id} \"{$issue->title}\" was rejected: {$reason}"
        );
    }

        // Feature 17: a report arrives. Admins get a plain notification.
    public function contentReported(ContentReport $report): void
    {
        $report->loadMissing('reporter.role', 'issue');

        $issue = $report->issue;
        $who = "{$report->reporter->name} ({$report->reporter->role->role_name})";

        $message = $report->isAboutComment()
            ? "{$who} reported a comment on issue #{$issue->id} \"{$issue->title}\"."
            : "{$who} reported issue #{$issue->id} \"{$issue->title}\".";

        // The notifications table keeps messages to 255 characters.
        $this->send(User::withRole(Role::ADMIN)->get(), $issue, Str::limit($message, 250));
    }



    public function slaEscalation(Issue $issue, Collection $supervisors, string $deadlineType, int $level): void
    {
        $message = "SLA {$deadlineType} deadline overdue for issue #{$issue->id} (escalation level {$level}).";
        $this->send($supervisors, $issue, $message);
    }

    public function hiddenContent(\App\Models\Issue|\App\Models\Comment $target): void
    {
        // Feature 19: linked to the post, and to the comment when it is one, so opening it leads there.
        if ($target instanceof Issue) {
            $this->send(collect([$target->student]), $target, 'Your post has been hidden.');
        } else {
            $this->send(collect([$target->author]), $target->issue, 'Your comment has been hidden.', $target);
        }
    }

    /** Feature 19 adds the reason, which is kept short enough to fit the 255 character message in full. */
    public function deletedContent(User $admin, User $author, string $kind, ?string $reason = null): void
    {
        $ending = ' was permanently deleted by an administrator.'.($reason === null ? '' : " Reason: {$reason}");

        $this->sendStandalone($admin, "A {$kind}{$ending}");
        if ($author->id !== $admin->id) $this->sendStandalone($author, "Your {$kind}{$ending}");
    }

    public function sendStandalone(User $user, string $message): void
    {
        Notification::create(['user_id' => $user->id, 'issue_id' => null, 'message' => Str::limit($message, 250)]);
    }

    private function send(Collection $users, Issue $issue, string $message, ?Comment $comment = null): void
    {
        foreach ($users as $user) {
            Notification::create([
                'user_id' => $user->id,
                'issue_id' => $issue->id,
                'comment_id' => $comment?->id,
                'message' => $message,
            ]);
        }
    }
}
