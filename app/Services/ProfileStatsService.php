<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Issue;
use App\Models\ReopenRequest;
use App\Models\User;

/** The numbers shown on a user's profile page. */
class ProfileStatsService
{
    /** Private numbers are only added when $seesAll is true. */
    public function statsFor(User $user, bool $seesAll): array
    {
        if ($user->isStudent()) {
            return $this->studentStats($user, $seesAll);
        }

        if ($user->isStaff()) {
            return $this->staffStats($user, $seesAll);
        }

        return [];
    }

    private function studentStats(User $user, bool $seesAll): array
    {
        $stats = [
            'Posts (approved)' => $user->submittedIssues()->live()->count(),
            'Comments written' => $this->visibleComments($user),
        ];

        if ($seesAll) {
            $stats['Posts resolved'] = $user->submittedIssues()->live()
                ->where('status', Issue::STATUS_RESOLVED)->count();
            $stats['Hidden posts'] = $user->submittedIssues()->onlyHidden()->count();
            $stats['Hidden comments'] = $this->hiddenComments($user);
        }

        return $stats;
    }

    private function staffStats(User $user, bool $seesAll): array
    {
        $stats = ['Comments written' => $this->visibleComments($user)];

        if ($seesAll) {
            $stats['Issues assigned now'] = $this->currentIssues($user)
                ->where('status', '!=', Issue::STATUS_RESOLVED)->count();
            $stats['Issues resolved'] = $this->currentIssues($user)
                ->where('status', Issue::STATUS_RESOLVED)->count();
            $stats['Times reopened'] = $this->timesReopened($user);
            $stats['Hidden comments'] = $this->hiddenComments($user);
        }

        return $stats;
    }

    private function visibleComments(User $user): int
    {
        return Comment::where('user_id', $user->id)->notHidden()->count();
    }

    private function hiddenComments(User $user): int
    {
        return Comment::where('user_id', $user->id)->onlyHidden()->count();
    }

    /** Live issues whose newest assignment is this staff member. */
    private function currentIssues(User $user)
    {
        return Issue::live()->whereHas('currentAssignment', function ($assignment) use ($user) {
            $assignment->where('staff_assignments.staff_id', $user->id);
        });
    }

    /** Counts against whoever was assigned when the reopen was approved. */
    private function timesReopened(User $user): int
    {
        return ReopenRequest::where('status', ReopenRequest::STATUS_APPROVED)
            ->with('issue.assignments')
            ->get()
            ->filter(fn (ReopenRequest $request) => $request->issue->assignments
                ->where('assigned_at', '<=', $request->reviewed_at)
                ->sortBy('id')
                ->last()?->staff_id === $user->id)
            ->count();
    }
}