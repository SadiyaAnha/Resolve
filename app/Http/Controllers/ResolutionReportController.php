<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreResolutionReportRequest;
use App\Models\Issue;
use App\Services\IssueStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResolutionReportController extends Controller
{
    /** Staff: submit proof of work. Moves the issue from In Progress to Verification. */
    public function store(StoreResolutionReportRequest $request, Issue $issue, IssueStatusService $statuses): RedirectResponse
    {
        $data = $request->validated();
        $oldEvidence = $issue->resolutionReport?->evidence_path;
        $path = $request->file('evidence')->store('evidence', 'local');

        try {
            DB::transaction(function () use ($issue, $request, $data, $path, $statuses) {
                $issue->resolutionReport()->updateOrCreate([], [
                    'staff_id' => $request->user()->id,
                    'problem' => $data['problem'],
                    'cause' => $data['cause'],
                    'action_taken' => $data['action_taken'],
                    'evidence_path' => $path,
                ]);

                $statuses->changeStatus($issue, $request->user(), Issue::STATUS_VERIFICATION, 'Completion report submitted for verification.');
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        if ($oldEvidence) {
            Storage::disk('local')->delete($oldEvidence);
        }
        
        return redirect()
            ->route('issues.show', $issue)
            ->with('success', 'Report submitted. The issue is now waiting for admin verification.');
    }

    /** Admin: accept the staff report. Moves the issue from Verification to Resolved. */
    public function verify(Request $request, Issue $issue, IssueStatusService $statuses): RedirectResponse
    {
        $this->authorize('verify', $issue);

        $statuses->changeStatus($issue, $request->user(), Issue::STATUS_RESOLVED, 'Verified by admin.');

        return redirect()
            ->route('issues.show', $issue)
            ->with('success', 'Verified. The issue is now resolved.');
    }

    /**
     * Admin: reject the staff report. The report (and its evidence) is removed and the
     * issue goes back to In Progress, so the assigned staff can submit a new report.
     */
    public function reject(Request $request, Issue $issue, IssueStatusService $statuses): RedirectResponse
    {
        $this->authorize('verify', $issue);

        $report = $issue->resolutionReport;
        $evidencePath = $report?->evidence_path;

        DB::transaction(function () use ($issue, $report, $request, $statuses) {
            $report?->delete();

            $statuses->changeStatus($issue, $request->user(), Issue::STATUS_IN_PROGRESS, 'Marked not completed by admin. Report removed; staff must resubmit.');
        });

        if ($evidencePath) {
            Storage::disk('local')->delete($evidencePath);
        }

        return redirect()
            ->route('issues.show', $issue)
            ->with('success', 'Marked as not completed. The issue is back In Progress and the staff can submit a new report.');
    }

    /** Shows the evidence picture to anyone allowed to see the issue. */
    public function evidence(Issue $issue): StreamedResponse
    {
        $this->authorize('view', $issue);

        $report = $issue->resolutionReport;
        abort_if(! $report || ! Storage::disk('local')->exists($report->evidence_path), 404);

        return Storage::disk('local')->response($report->evidence_path);
    }
}
