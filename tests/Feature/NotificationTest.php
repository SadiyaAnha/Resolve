<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 16: basic in-app notifications. */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitting_notifies_the_student_and_admins(): void
    {
        $student = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($student)->post('/issues', [
            'title' => 'Broken chair',
            'description' => 'The chair in the front row has a broken leg.',
            'location_details' => 'Room 101',
            'severity' => 1,
        ]);

        $this->assertSame(1, $student->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_assignment_notifies_staff_and_student(): void
    {
        $issue = Issue::factory()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('issues.assignment.store', $issue), ['staff_id' => $staff->id]);

        $this->assertSame(1, $staff->notifications()->count());
        $this->assertSame(1, $issue->student->notifications()->count());
    }

    public function test_a_status_change_notifies_others_but_not_the_person_who_made_it(): void
    {
        $issue = Issue::factory()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $issue->assignments()->create(['staff_id' => $staff->id, 'assigned_by' => $admin->id, 'assigned_at' => now()]);

        $this->actingAs($staff)
            ->patch(route('issues.status.update', $issue), ['status' => Issue::STATUS_UNDER_REVIEW]);

        $this->assertSame(1, $issue->student->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(0, $staff->notifications()->count());
    }

    public function test_opening_a_notification_marks_it_read_and_goes_to_the_issue(): void
    {
        $issue = Issue::factory()->create();
        $note = Notification::create(['user_id' => $issue->student_id, 'issue_id' => $issue->id, 'message' => 'Hello']);

        $this->actingAs($issue->student)
            ->post(route('notifications.open', $note->id))
            ->assertRedirect(route('issues.show', $issue));

        $this->assertTrue($note->fresh()->is_read);
    }

    public function test_a_user_cannot_open_someone_elses_notification(): void
    {
        $issue = Issue::factory()->create();
        $note = Notification::create(['user_id' => $issue->student_id, 'issue_id' => $issue->id, 'message' => 'Hello']);

        $this->actingAs(User::factory()->student()->create())
            ->post(route('notifications.open', $note->id))
            ->assertNotFound();

        $this->assertFalse($note->fresh()->is_read);
    }

    public function test_a_user_only_sees_their_own_notifications(): void
    {
        $issue = Issue::factory()->create();
        Notification::create(['user_id' => $issue->student_id, 'issue_id' => $issue->id, 'message' => 'Private message']);

        $this->actingAs($issue->student)->get('/notifications')->assertSee('Private message');
        $this->actingAs(User::factory()->student()->create())->get('/notifications')->assertDontSee('Private message');
    }

    public function test_staff_who_lost_an_issue_are_not_sent_to_a_forbidden_page(): void
    {
        $issue = Issue::factory()->create();
        $staff = User::factory()->staff()->create();
        $note = Notification::create(['user_id' => $staff->id, 'issue_id' => $issue->id, 'message' => 'Old assignment']);

        $this->actingAs($staff)
            ->post(route('notifications.open', $note->id))
            ->assertRedirect(route('notifications.index'));
    }

    public function test_mark_all_read_only_affects_the_current_user(): void
    {
        $issue = Issue::factory()->create();
        $other = User::factory()->student()->create();
        Notification::create(['user_id' => $issue->student_id, 'issue_id' => $issue->id, 'message' => 'A']);
        $otherNote = Notification::create(['user_id' => $other->id, 'issue_id' => $issue->id, 'message' => 'B']);

        $this->actingAs($issue->student)->post(route('notifications.read-all'));

        $this->assertSame(0, $issue->student->notifications()->where('is_read', false)->count());
        $this->assertFalse($otherNote->fresh()->is_read);
    }
}
