<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\User;
use App\Services\WorkloadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 8: Workload Distribution. */
class WorkloadTest extends TestCase
{
    use RefreshDatabase;

    private function assign(Issue $issue, User $staff): void
    {
        $issue->assignments()->create([
            'staff_id' => $staff->id,
            'assigned_by' => User::factory()->admin()->create()->id,
            'assigned_at' => now(),
        ]);
    }

    public function test_only_admins_can_open_the_workload_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('workload.index'))->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get(route('workload.index'))->assertForbidden();
        $this->actingAs(User::factory()->student()->create())->get(route('workload.index'))->assertForbidden();
    }

    public function test_workload_counts_open_issues_and_ignores_resolved_ones(): void
    {
        $busy = User::factory()->staff()->create();
        $free = User::factory()->staff()->create();

        $this->assign(Issue::factory()->create(), $busy);
        $this->assign(Issue::factory()->create(['status' => Issue::STATUS_IN_PROGRESS]), $busy);
        $this->assign(Issue::factory()->create(['status' => Issue::STATUS_RESOLVED]), $busy);

        $rows = app(WorkloadService::class)->staffWithLoad()->keyBy('id');

        $this->assertSame(2, $rows[$busy->id]->open_issues_count);
        $this->assertSame(0, $rows[$free->id]->open_issues_count);
    }

    public function test_the_least_loaded_staff_member_is_suggested(): void
    {
        $busy = User::factory()->staff()->create();
        $free = User::factory()->staff()->create();
        $this->assign(Issue::factory()->create(), $busy);

        $rows = app(WorkloadService::class)->staffWithLoad()->keyBy('id');

        $this->assertTrue($rows[$free->id]->is_suggested);
        $this->assertFalse($rows[$busy->id]->is_suggested);
    }

    public function test_a_reassigned_issue_counts_only_for_the_new_staff_member(): void
    {
        $first = User::factory()->staff()->create();
        $second = User::factory()->staff()->create();
        $issue = Issue::factory()->create();

        $this->assign($issue, $first);
        $this->assign($issue, $second);

        $rows = app(WorkloadService::class)->staffWithLoad()->keyBy('id');

        $this->assertSame(0, $rows[$first->id]->open_issues_count);
        $this->assertSame(1, $rows[$second->id]->open_issues_count);
    }

    public function test_the_current_assignee_is_never_suggested_for_reassignment(): void
    {
        $current = User::factory()->staff()->create(['name' => 'Aaron']);
        $other = User::factory()->staff()->create(['name' => 'Zed']);
        $this->assign(Issue::factory()->create(), $other);
        $this->assign(Issue::factory()->create(), $other); // Zed carries 2 open issues

        $issue = Issue::factory()->create();
        $this->assign($issue, $current);

        // Aaron has the fewest issues but already holds this one, so Zed is suggested.
        $rows = app(WorkloadService::class)->staffWithLoad($issue->fresh())->keyBy('id');

        $this->assertFalse($rows[$current->id]->is_suggested);
        $this->assertTrue($rows[$other->id]->is_suggested);
    }

    public function test_equal_workloads_are_settled_alphabetically(): void
    {
        User::factory()->staff()->create(['name' => 'Zara']);
        $anna = User::factory()->staff()->create(['name' => 'Anna']);

        $suggested = app(WorkloadService::class)->staffWithLoad()->firstWhere('is_suggested', true);

        $this->assertSame($anna->id, $suggested->id);
    }

    public function test_the_assign_dropdown_shows_each_persons_load_and_the_suggestion(): void
    {
        $busy = User::factory()->staff()->create(['name' => 'Busy Bee']);
        User::factory()->staff()->create(['name' => 'Free Fred']);
        $this->assign(Issue::factory()->create(), $busy);

        $issue = Issue::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('issues.show', $issue))
            ->assertOk()
            ->assertSee('Busy Bee · 1 open', false)
            ->assertSee('Free Fred · 0 open', false)
            ->assertSee('suggested');
    }

    public function test_the_workload_page_updates_after_a_reassignment(): void
    {
        $first = User::factory()->staff()->create(['name' => 'First Person']);
        $second = User::factory()->staff()->create(['name' => 'Second Person']);
        $admin = User::factory()->admin()->create();
        $issue = Issue::factory()->create(['title' => 'Broken ceiling fan']);
        $this->assign($issue, $first);

        $this->actingAs($admin)->post(route('issues.assignment.store', $issue), ['staff_id' => $second->id]);

        $rows = app(WorkloadService::class)->staffWithLoad()->keyBy('id');
        $this->assertSame(0, $rows[$first->id]->open_issues_count);
        $this->assertSame(1, $rows[$second->id]->open_issues_count);

        $this->actingAs($admin)->get(route('workload.index'))->assertOk()->assertSee('Broken ceiling fan');
    }
}

/** */
/**Done by Pranto */