<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 3: a new issue is approved by an admin before it goes live. */
class IssueApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $admin;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->student()->create();
        $this->admin = User::factory()->admin()->create();
        $this->staff = User::factory()->staff()->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Broken chair',
            'description' => 'The chair in the front row has a broken leg.',
            'category_text' => 'Furniture',
            'location_details' => 'Room 101',
        ], $overrides);
    }

    private function pendingIssue(array $overrides = []): Issue
    {
        return Issue::factory()->pendingApproval()->for($this->student, 'student')->create($overrides);
    }

    public function test_a_new_issue_waits_for_approval_and_the_admins_are_told(): void
    {
        $this->actingAs($this->student)->post('/issues', $this->validData())->assertRedirect();

        $issue = Issue::firstOrFail();
        $this->assertSame(Issue::APPROVAL_PENDING, $issue->approval_status);
        $this->assertSame(Issue::STATUS_SUBMITTED, $issue->status);
        $this->assertStringContainsString('approval', $this->admin->notifications()->firstOrFail()->message);
    }

    public function test_form_input_cannot_approve_an_issue(): void
    {
        $this->actingAs($this->student)->post('/issues', $this->validData([
            'approval_status' => Issue::APPROVAL_APPROVED,
            'reviewed_by' => $this->admin->id,
        ]));

        $issue = Issue::firstOrFail();
        $this->assertSame(Issue::APPROVAL_PENDING, $issue->approval_status);
        $this->assertNull($issue->reviewed_by);
    }

    public function test_a_pending_issue_is_hidden_from_the_board_and_other_students(): void
    {
        $issue = $this->pendingIssue(['title' => 'Secret pending title']);
        $other = User::factory()->student()->create();

        $this->actingAs($other)->get(route('issues.board'))->assertDontSee('Secret pending title');
        $this->actingAs($other)->get(route('issues.show', $issue))->assertForbidden();
        $this->actingAs($other)->get(route('issues.discussion', $issue))->assertNotFound();
        $this->actingAs($other)->post(route('issues.vote', $issue))->assertForbidden();

        $this->actingAs($this->student)->get(route('issues.index'))
            ->assertSee('Secret pending title')
            ->assertSee('Pending approval');
    }

    public function test_a_pending_issue_cannot_be_assigned_until_it_is_approved(): void
    {
        $issue = $this->pendingIssue();

        $this->actingAs($this->admin)
            ->post(route('issues.assignment.store', $issue), ['staff_id' => $this->staff->id])
            ->assertForbidden();

        $this->actingAs($this->admin)->post(route('issues.approve', $issue));

        $this->actingAs($this->admin)
            ->post(route('issues.assignment.store', $issue), ['staff_id' => $this->staff->id])
            ->assertSessionHasNoErrors();
    }

    public function test_approving_puts_the_issue_on_the_board_and_tells_the_reporter(): void
    {
        $issue = $this->pendingIssue(['title' => 'Now approved title']);

        $this->actingAs($this->admin)
            ->post(route('issues.approve', $issue))
            ->assertRedirect(route('approvals.index'));

        $issue->refresh();
        $this->assertSame(Issue::APPROVAL_APPROVED, $issue->approval_status);
        $this->assertSame($this->admin->id, $issue->reviewed_by);
        $this->assertNotNull($issue->reviewed_at);
        $this->assertSame(1, $this->student->notifications()->count());

        $this->actingAs(User::factory()->student()->create())
            ->get(route('issues.board'))
            ->assertSee('Now approved title');
    }

    public function test_rejecting_needs_a_reason_and_the_reporter_can_read_it(): void
    {
        $issue = $this->pendingIssue();

        $this->actingAs($this->admin)
            ->post(route('issues.reject', $issue), ['review_note' => ''])
            ->assertSessionHasErrors('review_note');
        $this->assertSame(Issue::APPROVAL_PENDING, $issue->fresh()->approval_status);

        $this->actingAs($this->admin)
            ->post(route('issues.reject', $issue), ['review_note' => 'This is not a campus problem.'])
            ->assertRedirect(route('approvals.index'));

        $issue->refresh();
        $this->assertSame(Issue::APPROVAL_REJECTED, $issue->approval_status);
        $this->assertSame('This is not a campus problem.', $issue->review_note);

        $this->actingAs($this->student)->get(route('issues.show', $issue))
            ->assertOk()
            ->assertSee('This is not a campus problem.');

        $this->assertStringContainsString('not approved', $this->student->notifications()->firstOrFail()->message);
    }

    public function test_only_admins_can_decide(): void
    {
        $issue = $this->pendingIssue();

        $this->actingAs($this->student)->post(route('issues.approve', $issue))->assertForbidden();
        $this->actingAs($this->staff)->post(route('issues.reject', $issue), ['review_note' => 'Not allowed.'])->assertForbidden();
        $this->actingAs($this->student)->get(route('approvals.index'))->assertForbidden();

        $this->assertSame(Issue::APPROVAL_PENDING, $issue->fresh()->approval_status);
    }

    public function test_a_decision_can_only_be_made_once(): void
    {
        $issue = $this->pendingIssue();

        $this->actingAs($this->admin)->post(route('issues.approve', $issue))->assertRedirect();

        $this->actingAs($this->admin)->post(route('issues.approve', $issue))->assertForbidden();
        $this->actingAs($this->admin)
            ->post(route('issues.reject', $issue), ['review_note' => 'Changed my mind.'])
            ->assertForbidden();
    }

    public function test_a_rejected_issue_can_be_deleted_but_a_pending_one_cannot(): void
    {
        $issue = $this->pendingIssue();

        $this->actingAs($this->admin)->delete(route('issues.destroy', $issue))->assertForbidden();

        $this->actingAs($this->admin)->post(route('issues.reject', $issue), ['review_note' => 'Duplicate of an old one.']);
        $this->actingAs($this->admin)->delete(route('issues.destroy', $issue))->assertRedirect();

        $this->assertDatabaseMissing('issues', ['id' => $issue->id]);
    }

    public function test_the_admin_sees_similar_issues_on_a_pending_issue_but_the_reporter_does_not(): void
    {
        Issue::factory()->create([
            'title' => 'Projector not working',
            'description' => 'The projector in room 301 will not turn on.',
        ]);
        $pending = $this->pendingIssue([
            'title' => 'Projector flickering',
            'description' => 'The projector in room 301 flickers and will not turn on.',
        ]);

        $this->actingAs($this->admin)->get(route('issues.show', $pending))
            ->assertOk()
            ->assertSee('Possibly similar issues')
            ->assertSee('Projector not working')
            ->assertSee('Approve issue');

        $this->actingAs($this->student)->get(route('issues.show', $pending))
            ->assertOk()
            ->assertDontSee('Possibly similar issues')
            ->assertSee('Waiting for admin approval');
    }

    public function test_the_approval_queue_lists_pending_and_rejected_issues(): void
    {
        $this->pendingIssue(['title' => 'Waiting in the queue']);
        $rejected = $this->pendingIssue(['title' => 'Already rejected one']);
        $this->actingAs($this->admin)->post(route('issues.reject', $rejected), ['review_note' => 'Spam post.']);

        $this->actingAs($this->admin)->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Waiting in the queue')
            ->assertDontSee('Already rejected one');

        $this->actingAs($this->admin)->get(route('approvals.index', ['tab' => 'rejected']))
            ->assertOk()
            ->assertSee('Already rejected one')
            ->assertSee('Spam post.');
    }

    public function test_two_pending_posts_with_the_same_title_show_up_as_similar_for_the_admin(): void
    {
        $data = ['title' => 'Water cooler leaking', 'description' => 'The water cooler near the library is leaking.'];
        $first = $this->pendingIssue($data);
        $second = $this->pendingIssue($data);

        $this->actingAs($this->admin)->get(route('issues.show', $second))
            ->assertOk()
            ->assertSee('Possibly similar issues')
            ->assertSee("#{$first->id} Water cooler leaking");
    }

    public function test_a_rejected_post_shows_a_clear_message_and_no_progress_bar_to_the_reporter(): void
    {
        $issue = $this->pendingIssue();

        $this->actingAs($this->student)->get(route('issues.show', $issue))->assertSee('Issue progress');

        $this->actingAs($this->admin)
            ->post(route('issues.reject', $issue), ['review_note' => 'This is not a campus problem.']);

        $this->actingAs($this->student)->get(route('issues.show', $issue))
            ->assertOk()
            ->assertSee('Your post was rejected')
            ->assertSee('This is not a campus problem.')
            ->assertDontSee('Issue progress');
    }
}