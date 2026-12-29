<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResolutionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private User $admin;
    private Issue $issue;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->staff = User::factory()->staff()->create();
        $this->admin = User::factory()->admin()->create();
        $this->issue = Issue::factory()->create(['status' => Issue::STATUS_IN_PROGRESS]);
        $this->issue->assignments()->create([
            'staff_id' => $this->staff->id,
            'assigned_at' => now(),
            'assigned_by' => $this->admin->id,
        ]);
    }

    private function report(array $overrides = []): array
    {
        return array_merge([
            'problem' => 'Wi-Fi down in room 101',
            'cause' => 'Faulty access point',
            'action_taken' => 'Replaced the access point',
            'confirm_resolved' => '1',
            'confirm_tested' => '1',
            'confirm_evidence' => '1',
            'confirm_no_further_action' => '1',
            'evidence' => UploadedFile::fake()->image('proof.jpg'),
        ], $overrides);
    }

    public function test_staff_report_moves_issue_to_verification(): void
    {
        $this->actingAs($this->staff)
            ->post(route('issues.report.store', $this->issue), $this->report())
            ->assertRedirect(route('issues.show', $this->issue));

        $this->assertSame(Issue::STATUS_VERIFICATION, $this->issue->fresh()->status);
        $report = $this->issue->fresh()->resolutionReport;
        $this->assertSame('Faulty access point', $report->cause);
        Storage::disk('local')->assertExists($report->evidence_path);
    }

    public function test_report_needs_every_field_checkbox_and_picture(): void
    {
        foreach (['problem', 'cause', 'action_taken', 'confirm_resolved', 'confirm_tested', 'confirm_evidence', 'confirm_no_further_action', 'evidence'] as $field) {
            $data = $this->report();
            unset($data[$field]);

            $this->actingAs($this->staff)
                ->post(route('issues.report.store', $this->issue), $data)
                ->assertSessionHasErrors($field);
        }

        $this->actingAs($this->staff)
            ->post(route('issues.report.store', $this->issue), $this->report(['evidence' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('evidence');

        $this->assertSame(Issue::STATUS_IN_PROGRESS, $this->issue->fresh()->status);
    }

    public function test_admin_and_other_staff_cannot_submit_the_report(): void
    {
        $this->actingAs($this->admin)
            ->post(route('issues.report.store', $this->issue), $this->report())
            ->assertForbidden();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('issues.report.store', $this->issue), $this->report())
            ->assertForbidden();

        $this->assertSame(Issue::STATUS_IN_PROGRESS, $this->issue->fresh()->status);
    }

    public function test_only_admin_can_verify_and_only_from_verification(): void
    {
        $this->actingAs($this->admin)->post(route('issues.verify', $this->issue))->assertForbidden();

        $this->actingAs($this->staff)->post(route('issues.report.store', $this->issue), $this->report());

        $this->actingAs($this->staff)->post(route('issues.verify', $this->issue))->assertForbidden();
        $this->assertSame(Issue::STATUS_VERIFICATION, $this->issue->fresh()->status);

        $this->actingAs($this->admin)->get(route('issues.show', $this->issue))->assertSee('Verify and resolve');
        $this->actingAs($this->admin)->get(route('issues.evidence', $this->issue))->assertOk();

        $this->actingAs($this->admin)
            ->post(route('issues.verify', $this->issue))
            ->assertRedirect(route('issues.show', $this->issue));

        $this->assertSame(Issue::STATUS_RESOLVED, $this->issue->fresh()->status);
    }

    public function test_admin_can_mark_not_completed_and_staff_can_resubmit(): void
    {
        $this->actingAs($this->admin)->post(route('issues.report.reject', $this->issue))->assertForbidden();

        $this->actingAs($this->staff)->post(route('issues.report.store', $this->issue), $this->report());
        $oldPath = $this->issue->fresh()->resolutionReport->evidence_path;

        $this->actingAs($this->staff)->post(route('issues.report.reject', $this->issue))->assertForbidden();
        $this->actingAs($this->admin)->get(route('issues.show', $this->issue))->assertSee('Not completed');

        $this->actingAs($this->admin)
            ->post(route('issues.report.reject', $this->issue))
            ->assertRedirect(route('issues.show', $this->issue));

        $issue = $this->issue->fresh();
        $this->assertSame(Issue::STATUS_IN_PROGRESS, $issue->status);
        $this->assertNull($issue->resolutionReport);
        Storage::disk('local')->assertMissing($oldPath);

        $this->actingAs($this->staff)->get(route('issues.show', $this->issue))->assertSee('Submit for verification');
        $this->actingAs($this->staff)->post(route('issues.report.store', $this->issue), $this->report(['cause' => 'Loose cable']));
        $this->assertSame(Issue::STATUS_VERIFICATION, $this->issue->fresh()->status);

        $this->actingAs($this->admin)->post(route('issues.verify', $this->issue));
        $this->assertSame(Issue::STATUS_RESOLVED, $this->issue->fresh()->status);
        $this->assertSame('Loose cable', $this->issue->fresh()->resolutionReport->cause);
    }

    public function test_admin_can_delete_only_resolved_issues_and_everything_is_removed(): void
    {
        $this->actingAs($this->admin)->delete(route('issues.destroy', $this->issue))->assertForbidden();

        $this->actingAs($this->staff)->post(route('issues.report.store', $this->issue), $this->report());
        $path = $this->issue->fresh()->resolutionReport->evidence_path;
        $this->actingAs($this->admin)->post(route('issues.verify', $this->issue));

        $this->actingAs($this->staff)->delete(route('issues.destroy', $this->issue))->assertForbidden();

        // The list shows the delete button to the admin only.
        $deleteButton = '>Delete</button>';
        $this->actingAs($this->admin)->get(route('issues.index'))->assertSee($deleteButton, false);
        $this->actingAs($this->staff)->get(route('issues.index'))->assertDontSee($deleteButton, false);
        $this->actingAs($this->issue->student)->get(route('issues.index'))->assertDontSee($deleteButton, false);

        $this->actingAs($this->admin)
            ->delete(route('issues.destroy', $this->issue))
            ->assertRedirect(route('issues.index'));

        $id = $this->issue->id;
        $this->assertDatabaseMissing('issues', ['id' => $id]);
        $this->assertDatabaseMissing('resolution_reports', ['issue_id' => $id]);
        $this->assertDatabaseMissing('issue_status_histories', ['issue_id' => $id]);
        $this->assertDatabaseMissing('staff_assignments', ['issue_id' => $id]);
        $this->assertSame(0, Notification::where('issue_id', $id)->orWhereNull('issue_id')->count());
        Storage::disk('local')->assertMissing($path);
    }
}
