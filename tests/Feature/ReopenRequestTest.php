<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\Notification;
use App\Models\ReopenRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 12: reopen and review. */
class ReopenRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $staff;
    private User $admin;
    private Issue $issue;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->student()->create();
        $this->staff = User::factory()->staff()->create();
        $this->admin = User::factory()->admin()->create();

        $this->issue = Issue::factory()->create([
            'student_id' => $this->student->id,
            'status' => Issue::STATUS_RESOLVED,
        ]);
        $this->issue->assignments()->create([
            'staff_id' => $this->staff->id,
            'assigned_at' => now(),
            'assigned_by' => $this->admin->id,
        ]);
    }

    private function pendingRequest(): ReopenRequest
    {
        return $this->issue->reopenRequests()->create([
            'requested_by' => $this->student->id,
            'reason' => 'The projector still flickers badly.',
        ]);
    }

    public function test_the_reporter_can_request_a_reopen_and_admins_are_notified(): void
    {
        $this->actingAs($this->student)
            ->post(route('issues.reopen.store', $this->issue), ['reason' => 'The projector still flickers.'])
            ->assertRedirect(route('issues.show', $this->issue));

        $this->assertDatabaseHas('reopen_requests', [
            'issue_id' => $this->issue->id,
            'requested_by' => $this->student->id,
            'status' => ReopenRequest::STATUS_PENDING,
        ]);
        $this->assertSame(Issue::STATUS_RESOLVED, $this->issue->fresh()->status);
        $this->assertSame(1, Notification::where('user_id', $this->admin->id)->count());
    }

    public function test_a_reason_is_required(): void
    {
        $this->actingAs($this->student)
            ->post(route('issues.reopen.store', $this->issue), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->student)
            ->post(route('issues.reopen.store', $this->issue), ['reason' => 'short'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(0, ReopenRequest::count());
    }

    public function test_only_the_reporter_can_request_a_reopen(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->post(route('issues.reopen.store', $this->issue), ['reason' => 'I also see this problem.'])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->post(route('issues.reopen.store', $this->issue), ['reason' => 'Staff should not do this.'])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('issues.reopen.store', $this->issue), ['reason' => 'Admin should not do this.'])
            ->assertForbidden();

        $this->assertSame(0, ReopenRequest::count());
    }

    // public function test_only_a_resolved_issue_can_be_reopened(): void
    // {
    //     $this->issue->update(['status' => Issue::STATUS_IN_PROGRESS]);

    //     $this->actingAs($this->student)
    //         ->post(route('issues.reopen.store', $this->issue), ['reason' => 'It is still broken today.'])
    //         ->assertForbidden();
    // }

    public function test_only_a_resolved_issue_can_be_reopened(): void
    {
    $this->issue->forceFill([
        'status' => Issue::STATUS_IN_PROGRESS,
    ])->save();

    $this->actingAs($this->student)
        ->post(route('issues.reopen.store', $this->issue), [
            'reason' => 'It is still broken today.',
        ])
        ->assertForbidden();
    }

    public function test_only_one_request_can_be_pending_at_a_time(): void
    {
        $this->pendingRequest();

        $this->actingAs($this->student)
            ->post(route('issues.reopen.store', $this->issue), ['reason' => 'Sending the same thing again.'])
            ->assertForbidden();

        $this->assertSame(1, ReopenRequest::count());
    }

    public function test_approval_reopens_the_issue_and_notifies_the_reporter_and_staff(): void
    {
        $reopenRequest = $this->pendingRequest();

        $this->actingAs($this->admin)
            ->post(route('reopen-requests.approve', $reopenRequest), ['review_note' => 'Sending staff back.'])
            ->assertRedirect(route('issues.show', $this->issue));

        $this->assertSame(Issue::STATUS_IN_PROGRESS, $this->issue->fresh()->status);

        $reopenRequest->refresh();
        $this->assertSame(ReopenRequest::STATUS_APPROVED, $reopenRequest->status);
        $this->assertSame($this->admin->id, $reopenRequest->reviewed_by);
        $this->assertSame('Sending staff back.', $reopenRequest->review_note);
        $this->assertNotNull($reopenRequest->reviewed_at);

        $this->assertDatabaseHas('issue_status_histories', [
            'issue_id' => $this->issue->id,
            'old_status' => Issue::STATUS_RESOLVED,
            'new_status' => Issue::STATUS_IN_PROGRESS,
            'changed_by' => $this->admin->id,
        ]);

        // Exactly one message each, so the generic status notification was not sent as well.
        $this->assertSame(1, Notification::where('user_id', $this->staff->id)->count());
        $this->assertSame(1, Notification::where('user_id', $this->student->id)->count());
    }

    public function test_rejection_needs_a_reason_and_keeps_the_issue_resolved(): void
    {
        $reopenRequest = $this->pendingRequest();

        $this->actingAs($this->admin)
            ->post(route('reopen-requests.reject', $reopenRequest), ['review_note' => ''])
            ->assertSessionHasErrors('review_note');

        $this->assertSame(ReopenRequest::STATUS_PENDING, $reopenRequest->fresh()->status);

        $this->actingAs($this->admin)
            ->post(route('reopen-requests.reject', $reopenRequest), ['review_note' => 'Wi-Fi works fine in that room.'])
            ->assertRedirect(route('issues.show', $this->issue));

        $reopenRequest->refresh();
        $this->assertSame(ReopenRequest::STATUS_REJECTED, $reopenRequest->status);
        $this->assertSame('Wi-Fi works fine in that room.', $reopenRequest->review_note);
        $this->assertSame(Issue::STATUS_RESOLVED, $this->issue->fresh()->status);

        $message = Notification::where('user_id', $this->student->id)->value('message');
        $this->assertStringContainsString('rejected', $message);
        $this->assertStringContainsString('Wi-Fi works fine', $message);
    }

    public function test_only_admins_can_review(): void
    {
        $reopenRequest = $this->pendingRequest();

        $this->actingAs($this->student)->post(route('reopen-requests.approve', $reopenRequest))->assertForbidden();
        $this->actingAs($this->staff)->post(route('reopen-requests.approve', $reopenRequest))->assertForbidden();
        $this->actingAs($this->student)->post(route('reopen-requests.reject', $reopenRequest), ['review_note' => 'nope nope'])->assertForbidden();

        $this->assertSame(ReopenRequest::STATUS_PENDING, $reopenRequest->fresh()->status);
    }

    public function test_a_request_can_only_be_reviewed_once(): void
    {
        $reopenRequest = $this->pendingRequest();

        $this->actingAs($this->admin)->post(route('reopen-requests.approve', $reopenRequest))->assertRedirect();

        $this->actingAs($this->admin)->post(route('reopen-requests.approve', $reopenRequest))->assertForbidden();
        $this->actingAs($this->admin)
            ->post(route('reopen-requests.reject', $reopenRequest), ['review_note' => 'Too late now.'])
            ->assertForbidden();
    }

    public function test_the_reporter_can_ask_again_after_a_rejection(): void
    {
        $reopenRequest = $this->pendingRequest();
        $reopenRequest->forceFill(['status' => ReopenRequest::STATUS_REJECTED])->save();

        $this->actingAs($this->student)
            ->post(route('issues.reopen.store', $this->issue), ['reason' => 'Here is more detail about it.'])
            ->assertRedirect(route('issues.show', $this->issue));

        $this->assertSame(2, $this->issue->reopenRequests()->count());
    }

    public function test_an_issue_with_a_pending_request_cannot_be_deleted(): void
    {
        $this->pendingRequest();

        $this->actingAs($this->admin)
            ->delete(route('issues.destroy', $this->issue))
            ->assertForbidden();

        $this->assertDatabaseHas('issues', ['id' => $this->issue->id]);
    }

    public function test_the_issue_page_shows_the_right_controls_to_each_role(): void
    {
        $this->actingAs($this->student)
            ->get(route('issues.show', $this->issue))
            ->assertOk()
            ->assertSee('Request reopen');

        $this->pendingRequest();

        $this->actingAs($this->student)
            ->get(route('issues.show', $this->issue))
            ->assertOk()
            ->assertSee('An admin will review your request')
            ->assertDontSee('Request reopen');

        $this->actingAs($this->admin)
            ->get(route('issues.show', $this->issue))
            ->assertOk()
            ->assertSee('Approve and reopen');
    }
}