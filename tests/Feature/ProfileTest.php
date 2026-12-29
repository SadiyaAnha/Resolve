<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\User;
use App\Services\ProfileStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_counts_are_exact(): void
    {
        $student = User::factory()->student()->create();
        Issue::factory()->create(['student_id' => $student->id]);
        Issue::factory()->create(['student_id' => $student->id, 'status' => Issue::STATUS_RESOLVED]);
        Issue::factory()->pendingApproval()->create(['student_id' => $student->id]);
        $hidden = Issue::factory()->create(['student_id' => $student->id]);
        $hidden->forceFill(['hidden_at' => now()])->save();
        $hidden->comments()->create(['user_id' => $student->id, 'body' => 'Seen']);
        $hidden->comments()->create(['user_id' => $student->id, 'body' => 'Bad'])
            ->forceFill(['hidden_at' => now()])->save();

        $stats = app(ProfileStatsService::class)->statsFor($student, true);

        $this->assertSame(2, $stats['Posts (approved)']);
        $this->assertSame(1, $stats['Posts resolved']);
        $this->assertSame(1, $stats['Comments written']);
        $this->assertSame(1, $stats['Hidden posts']);
        $this->assertSame(1, $stats['Hidden comments']);
    }

    public function test_a_reopen_counts_against_the_staff_member_of_that_time(): void
    {
        [$first, $second] = User::factory()->staff()->count(2)->create();
        $admin = User::factory()->admin()->create();
        $issue = Issue::factory()->create(['status' => Issue::STATUS_IN_PROGRESS]);

        $issue->assignments()->create(['staff_id' => $first->id, 'assigned_by' => $admin->id, 'assigned_at' => now()->subDays(2)]);
        $issue->reopenRequests()->create(['requested_by' => $issue->student_id, 'reason' => 'Still broken'])
            ->forceFill(['status' => 'Approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now()->subDay()])->save();
        $issue->assignments()->create(['staff_id' => $second->id, 'assigned_by' => $admin->id, 'assigned_at' => now()]);

        $profiles = app(ProfileStatsService::class);

        $this->assertSame(1, $profiles->statsFor($first, true)['Times reopened']);
        $this->assertSame(0, $profiles->statsFor($second, true)['Times reopened']);
        $this->assertSame(1, $profiles->statsFor($second, true)['Issues assigned now']);
    }

    public function test_only_the_person_and_admins_see_private_numbers(): void
    {
        $staff = User::factory()->staff()->create();

        foreach ([$staff, User::factory()->admin()->create()] as $viewer) {
            $this->actingAs($viewer)->get(route('profile.show', $staff))->assertOk()->assertSee('Times reopened');
        }

        $this->actingAs(User::factory()->student()->create())->get(route('profile.show', $staff))
            ->assertOk()
            ->assertSee('Comments written')
            ->assertDontSee('Times reopened')
            ->assertDontSee('Hidden comments');
    }
}