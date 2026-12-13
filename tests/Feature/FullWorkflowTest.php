<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Integration test of the Phase 1 demo sequence across all four modules. */
class FullWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_first_demo_sequence_works_end_to_end(): void
    {
        $student = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $otherStaff = User::factory()->staff()->create();

        // Student submits.
        $this->actingAs($student)->post('/issues', [
            'title' => 'Projector not working',
            'description' => 'The projector in room 301 will not turn on.',
            'category_text' => 'IT',
            'location_details' => 'Building 4, Room 301',
            'severity' => 3,
        ])->assertSessionHasNoErrors();
        $issue = Issue::firstOrFail();

        // Admin approves the new issue (Feature 3).
        $this->actingAs($admin)->post(route('issues.approve', $issue))->assertSessionHasNoErrors();

        // Admin views and assigns.
        $this->actingAs($admin)->get(route('issues.show', $issue))->assertOk();
        $this->actingAs($admin)
            ->post(route('issues.assignment.store', $issue), ['staff_id' => $staff->id])
            ->assertSessionHasNoErrors();

        // Assigned staff updates; the other staff member cannot.
        $this->actingAs($staff)->get(route('issues.show', $issue))->assertOk();
        $this->actingAs($staff)
            ->patch(route('issues.status.update', $issue), ['status' => Issue::STATUS_UNDER_REVIEW])
            ->assertSessionHasNoErrors();
        $this->actingAs($otherStaff)
            ->patch(route('issues.status.update', $issue), ['status' => Issue::STATUS_IN_PROGRESS])
            ->assertForbidden();

        // Student sees the latest status and the related notifications.
        $this->actingAs($student)->get(route('issues.show', $issue))
            ->assertOk()
            ->assertSee(Issue::STATUS_UNDER_REVIEW);
        $this->actingAs($student)->get('/notifications')
            ->assertSee('moved from Submitted to Under Review');

        $this->assertSame(2, $issue->statusHistories()->count());
    }
}
