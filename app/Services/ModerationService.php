<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Feature 17: filing reports, and the admin's decision on them. */
class ModerationService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    /**
     * A student or staff member reports a post or a comment. The admins get a notification.
     * $details holds the title and description written in the report overlay.
     */
    public function report(User $reporter, Issue|Comment $target, array $details): ContentReport
    {
        return DB::transaction(function () use ($reporter, $target, $details) {
            $report = ContentReport::create([
                'reporter_id' => $reporter->id,
                'issue_id' => $target instanceof Comment ? $target->issue_id : $target->id,
                'comment_id' => $target instanceof Comment ? $target->id : null,
                'title' => $details['title'],
                'description' => $details['description'],
            ]);

            $this->notifications->contentReported($report);

            return $report;
        });
    }

    /** Hide the reported post or comment. Everyone else who reported it is answered by the same decision. */
    public function hide(ContentReport $report, User $admin, string $reason): void
    {
        DB::transaction(function () use ($report, $admin, $reason) {
            $target = $report->target();
            $target->hidden_at = now();
            $target->hidden_by = $admin->id;
            $target->hidden_reason = $reason;
            $target->save();
            $this->notifications->hiddenContent($target);

            $this->markReviewed($report, ContentReport::STATUS_HIDDEN, $admin, $reason);

            ContentReport::pending()
                ->about($target)
                ->where('id', '!=', $report->id)
                ->get()
                ->each(fn (ContentReport $other) => $this->markReviewed($other, ContentReport::STATUS_HIDDEN, $admin, $reason));
        });
    }

    /** Leave the post or comment as it is. Only this report is closed. */
    public function ignore(ContentReport $report, User $admin, string $reason): void
    {
        $this->markReviewed($report, ContentReport::STATUS_IGNORED, $admin, $reason);
    }

    private function markReviewed(ContentReport $report, string $decision, User $admin, string $reason): void
    {
        $report->status = $decision;
        $report->reviewed_by = $admin->id;
        $report->review_note = $reason;
        $report->reviewed_at = now();
        $report->save();
    }
}