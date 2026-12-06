<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Features 5 and 6: Staff Assignment Management and Issue Status Tracking. */
class AssignmentAndStatusTest extends TestCase
{
    use RefreshDatabase;

    private function assign(Issue $issue, User $staff, ?User $admin = null): void
    {
        $issue->assignments()->create([
            'staff_id' => $staff->id,
            'assigned_by' => ($admin ?? User::factory()->admin()->create())->id,
            'assigned_at' => now(),
        ]);
    }

    public function test_an_admin_can_assign_an_issue_to_staff(): void
    {
        $issue = Issue::factory()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('issues.assignment.store', $issue), ['staff_id' => $staff->id])
            ->assertRedirect(route('issues.show', $issue));

        $this->assertDatabaseHas('staff_assignments', [
            'issue_id' => $issue->id,
            'staff_id' => $staff->id,
            'assigned_by' => $admin->id,
        ]);
    }

    public function test_students_and_staff_cannot_assign(): void
    {
        $issue = Issue::factory()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($issue->student)
            ->post(route('issues.assignment.store', $issue), ['staff_id' => $staff->id])
            ->assertForbidden();
        $this->actingAs($staff)
            ->post(route('issues.assignment.store', $issue), ['staff_id' => $staff->id])
            ->assertForbidden();

        $this->assertDatabaseCount('staff_assignments', 0);
    }

    public function test_an_issue_cannot_be_assigned_to_a_non_staff_user(): void
    {
        $issue = Issue::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('issues.assignment.store', $issue), ['staff_id' => $issue->student_id])
            ->assertSessionHasErrors('staff_id');
    }

    public function test_reassignment_moves_access_to_the_new_staff_member(): void
    {
        $issue = Issue::factory()->create();
        $first = User::factory()->staff()->create();
        $second = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $this->assign($issue, $first, $admin);

        $this->actingAs($admin)
            ->post(route('issues.assignment.store', $issue), ['staff_id' => $second->id])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('staff_assignments', 2);
        $this->actingAs($first)->get(route('issues.show', $issue->fresh()))->assertForbidden();
        $this->actingAs($second)->get(route('issues.show', $issue->fresh()))->assertOk();
    }

    public function test_the_same_staff_member_cannot_be_assigned_twice_in_a_row(): void
    {
        $issue = Issue::factory()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $this->assign($issue, $staff, $admin);

        $this->actingAs($admin)
            ->post(route('issues.assignment.store', $issue), ['staff_id' => $staff->id])
            ->assertSessionHasErrors('staff_id');
    }

    public function test_a_resolved_issue_cannot_be_reassigned(): void
    {
        $issue = Issue::factory()->create(['status' => Issue::STATUS_RESOLVED]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('issues.assignment.store', $issue), ['staff_id' => User::factory()->staff()->create()->id])
            ->assertForbidden();
    }

    public function test_assigned_staff_can_update_status_and_history_is_recorded(): void
    {
        $issue = Issue::factory()->create();
        $staff = User::factory()->staff()->create();
        $this->assign($issue, $staff);

        $this->actingAs($staff)
            ->patch(route('issues.status.update', $issue), [
                'status' => Issue::STATUS_UNDER_REVIEW,
                'note' => 'Checking it today.',
            ])
            ->assertRedirect(route('issues.show', $issue));

        $this->assertSame(Issue::STATUS_UNDER_REVIEW, $issue->fresh()->status);
        $this->assertDatabaseHas('issue_status_histories', [
            'issue_id' => $issue->id,
            'changed_by' => $staff->id,
            'old_status' => Issue::STATUS_SUBMITTED,
            'new_status' => Issue::STATUS_UNDER_REVIEW,
            'note' => 'Checking it today.',
        ]);
    }

    public function test_an_unassigned_staff_member_cannot_update_or_view_the_issue(): void
    {
        $issue = Issue::factory()->create();
        $this->assign($issue, User::factory()->staff()->create());
        $otherStaff = User::factory()->staff()->create();

        $this->actingAs($otherStaff)->get(route('issues.show', $issue))->assertForbidden();
        $this->actingAs($otherStaff)
            ->patch(route('issues.status.update', $issue), ['status' => Issue::STATUS_UNDER_REVIEW])
            ->assertForbidden();

        $this->assertSame(Issue::STATUS_SUBMITTED, $issue->fresh()->status);
    }

    public function test_a_student_cannot_change_status(): void
    {
        $issue = Issue::factory()->create();
        $this->assign($issue, User::factory()->staff()->create());

        $this->actingAs($issue->student)
            ->patch(route('issues.status.update', $issue), ['status' => Issue::STATUS_UNDER_REVIEW])
            ->assertForbidden();
    }

    public function test_statuses_cannot_be_skipped_or_invented(): void
    {
        $issue = Issue::factory()->create();
        $staff = User::factory()->staff()->create();
        $this->assign($issue, $staff);

        foreach ([Issue::STATUS_RESOLVED, 'Banana', ''] as $bad) {
            $this->actingAs($staff)
                ->patch(route('issues.status.update', $issue), ['status' => $bad])
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(Issue::STATUS_SUBMITTED, $issue->fresh()->status);
    }

    public function test_an_unassigned_issue_cannot_progress_even_for_an_admin(): void
    {
        $issue = Issue::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('issues.status.update', $issue), ['status' => Issue::STATUS_UNDER_REVIEW])
            ->assertSessionHasErrors('status');
    }

    public function test_the_status_form_cannot_reach_verification_or_resolved(): void
    {
        $issue = Issue::factory()->create(['status' => Issue::STATUS_IN_PROGRESS]);
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $this->assign($issue, $staff, $admin);

        foreach ([$staff, $admin] as $user) {
            foreach ([Issue::STATUS_VERIFICATION, Issue::STATUS_RESOLVED] as $status) {
                $this->actingAs($user)
                    ->patch(route('issues.status.update', $issue), ['status' => $status])
                    ->assertSessionHasErrors('status');
            }
        }

        $this->assertSame(Issue::STATUS_IN_PROGRESS, $issue->fresh()->status);
    }

    public function test_the_note_length_boundary_is_enforced(): void
    {
        $issue = Issue::factory()->create();
        $staff = User::factory()->staff()->create();
        $this->assign($issue, $staff);

        $this->actingAs($staff)
            ->patch(route('issues.status.update', $issue), [
                'status' => Issue::STATUS_UNDER_REVIEW,
                'note' => str_repeat('a', 501),
            ])
            ->assertSessionHasErrors('note');
    }
}
