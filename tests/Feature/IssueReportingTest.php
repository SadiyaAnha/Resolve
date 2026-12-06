<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 1: Structured Issue Reporting. */
class IssueReportingTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Wi-Fi outage',
            'description' => 'There has been no Wi-Fi on this floor since morning.',
            'category_text' => 'IT',
            'location_details' => 'Building 2, Floor 3',
            'severity' => 2,
        ], $overrides);
    }

    public function test_a_student_submission_saves_the_issue_and_first_history_row(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post('/issues', $this->validData())->assertRedirect();

        $issue = Issue::firstOrFail();
        $this->assertSame($student->id, $issue->student_id);
        $this->assertSame(Issue::STATUS_SUBMITTED, $issue->status);
        $this->assertDatabaseHas('issue_status_histories', [
            'issue_id' => $issue->id,
            'old_status' => null,
            'new_status' => Issue::STATUS_SUBMITTED,
            'changed_by' => $student->id,
        ]);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->post('/issues', [])
            ->assertSessionHasErrors(['title', 'description', 'location_details']);

        $this->assertDatabaseCount('issues', 0);
    }

    public function test_length_boundaries_are_enforced(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->post('/issues', $this->validData(['title' => str_repeat('a', 121)]))
            ->assertSessionHasErrors('title');
        $this->actingAs($student)
            ->post('/issues', $this->validData(['title' => 'abcd']))
            ->assertSessionHasErrors('title');

        $this->actingAs($student)
            ->post('/issues', $this->validData(['title' => str_repeat('a', 120)]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('issues', 1);
    }

    public function test_the_category_is_optional_in_phase_one(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->post('/issues', $this->validData(['category_text' => '']))
            ->assertSessionHasNoErrors();

        $this->assertNull(Issue::firstOrFail()->category_id);
    }

    public function test_form_input_cannot_set_the_owner_or_status(): void
    {
        $student = User::factory()->student()->create();
        $victim = User::factory()->student()->create();

        $this->actingAs($student)->post('/issues', $this->validData([
            'student_id' => $victim->id,
            'status' => Issue::STATUS_RESOLVED,
        ]));

        $issue = Issue::firstOrFail();
        $this->assertSame($student->id, $issue->student_id);
        $this->assertSame(Issue::STATUS_SUBMITTED, $issue->status);
    }

    public function test_staff_and_admins_cannot_submit_issues_in_phase_one(): void
    {
        $this->actingAs(User::factory()->staff()->create())->post('/issues', $this->validData())->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post('/issues', $this->validData())->assertForbidden();
        $this->assertDatabaseCount('issues', 0);
    }

    public function test_html_in_an_issue_is_escaped(): void
    {
        $student = User::factory()->student()->create();
        $issue = Issue::factory()->for($student, 'student')->create(['title' => '<script>alert(1)</script>']);

        $this->actingAs($student)
            ->get(route('issues.show', $issue))
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
