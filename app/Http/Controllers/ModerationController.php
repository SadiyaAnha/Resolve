<?php

namespace App\Http\Controllers;

use App\Http\Requests\ModerationDecisionRequest;
use App\Models\ContentReport;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Feature 17: the admin's Moderation section, Reports subsection. */
class ModerationController extends Controller
{
    /** Reports waiting for a decision (oldest first), or the ones already decided. */
    public function reports(Request $request): View
    {
        $tab = $request->query('tab') === 'reviewed' ? 'reviewed' : 'pending';

        $reports = ContentReport::with(['reporter.role', 'issue', 'comment.author'])
            ->when(
                $tab === 'reviewed',
                fn ($query) => $query->where('status', '!=', ContentReport::STATUS_PENDING)->latest('reviewed_at'),
                fn ($query) => $query->pending()->oldest('id')
            )
            ->paginate(15)
            ->withQueryString();

        return view('moderation.reports.index', [
            'reports' => $reports,
            'tab' => $tab,
            'pendingCount' => ContentReport::pending()->count(),
            'reviewedCount' => ContentReport::where('status', '!=', ContentReport::STATUS_PENDING)->count(),
        ]);
    }

    /** One report: who reported it, what was reported, and the response actions. */
    public function show(ContentReport $report): View
    {
        $report->load(['reporter.role', 'issue.student', 'comment.author.role', 'comment.hiddenBy', 'issue.hiddenBy', 'reviewer']);

        return view('moderation.reports.show', ['report' => $report]);
    }

    public function hide(ModerationDecisionRequest $request, ContentReport $report, ModerationService $moderation): RedirectResponse
    {
        $what = $report->isAboutComment() ? 'comment' : 'post';

        $moderation->hide($report, $request->user(), $request->validated('reason'));

        return redirect()
            ->route('moderation.reports.index')
            ->with('success', "The {$what} was hidden from students and staff.");
    }

    public function ignore(ModerationDecisionRequest $request, ContentReport $report, ModerationService $moderation): RedirectResponse
    {
        $moderation->ignore($report, $request->user(), $request->validated('reason'));

        return redirect()
            ->route('moderation.reports.index')
            ->with('success', 'Report ignored. The reason was saved.');
    }
}