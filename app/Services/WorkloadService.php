<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;

/** Feature 8: works out how many open issues each staff member is carrying. */
class WorkloadService
{
    /**
     * Every staff member (A to Z) with their current workload attached:
     *   $staff->openIssues        the issues they are handling right now
     *   $staff->open_issues_count how many that is
     *   $staff->is_suggested      true for the least-loaded person
     *
     * Pass an issue when choosing who to (re)assign it to: the person who already
     * has that issue is never suggested.
     */
    public function staffWithLoad(?Issue $issue = null): Collection
    {
        $openByStaff = $this->openIssuesByStaff();
        $currentStaffId = $issue?->currentAssignment?->staff_id;

        $staff = User::withRole(Role::STAFF)->orderBy('name')->get();

        foreach ($staff as $member) {
            $open = $openByStaff->get($member->id, collect());

            $member->setRelation('openIssues', $open);
            $member->open_issues_count = $open->count();
        }

        // The list is already A to Z, and sortBy keeps that order for ties,
        // so equal workloads are settled alphabetically.
        $suggested = $staff
            ->reject(fn (User $member) => $member->id === $currentStaffId)
            ->sortBy('open_issues_count')
            ->first();

        foreach ($staff as $member) {
            $member->is_suggested = $suggested !== null && $member->id === $suggested->id;
        }

        return $staff;
    }

    /**
     * Open issues grouped by the staff member who currently holds them.
     * An issue is open until it is Resolved. Only its newest assignment counts,
     * so a reassigned issue is never counted for the previous person.
     */
    private function openIssuesByStaff(): Collection
    {
        return Issue::live()->where('status', '!=', Issue::STATUS_RESOLVED)
            ->with('currentAssignment')
            ->orderBy('id')
            ->get()
            ->filter(fn (Issue $issue) => $issue->currentAssignment !== null)
            ->groupBy(fn (Issue $issue) => $issue->currentAssignment->staff_id);
    }
}

/**the logic: counts open issues per staff member and picks the suggestion */
/**Done by Pranto*/