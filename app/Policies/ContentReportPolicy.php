<?php

namespace App\Policies;

use App\Models\ContentReport;
use App\Models\User;

class ContentReportPolicy
{
    /** Only an admin, and only while the report is still waiting for a decision. */
    public function review(User $user, ContentReport $report): bool
    {
        return $user->isAdmin() && $report->isPending();
    }
}