<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriorityVotingTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_upvote_and_pressing_again_removes_the_vote(): void
    {
        $issue = Issue::factory()->create();
        $voter = User::factory()->student()->create();

        $this->actingAs($voter)->post(route('issues.vote', $issue))->assertRedirect();
        $this->assertSame(1, $issue->votes()->count());

        $this->actingAs($voter)->post(route('issues.vote', $issue));
        $this->assertSame(0, $issue->votes()->count());
    }

    public function test_one_vote_per_student_and_votes_from_different_students_add_up(): void
    {
        $issue = Issue::factory()->create();
        foreach (User::factory()->student()->count(3)->create() as $student) {
            $this->actingAs($student)->post(route('issues.vote', $issue));
        }

        $this->assertSame(3, $issue->votes()->count());
    }

    public function test_students_cannot_upvote_their_own_issue_and_staff_and_admin_cannot_upvote(): void
    {
        $issue = Issue::factory()->create();

        $this->actingAs($issue->student)->post(route('issues.vote', $issue))->assertForbidden();
        $this->actingAs(User::factory()->staff()->create())->post(route('issues.vote', $issue))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('issues.vote', $issue))->assertForbidden();

        $this->assertSame(0, $issue->votes()->count());
    }

    public function test_priority_uses_votes_first_then_severity(): void
    {
        $critical = Issue::factory()->create(['title' => 'Critical no votes', 'severity' => 4]);
        $voted = Issue::factory()->create(['title' => 'Low with votes', 'severity' => 1]);
        $high = Issue::factory()->create(['title' => 'High no votes', 'severity' => 3]);

        foreach (User::factory()->student()->count(2)->create() as $student) {
            $this->actingAs($student)->post(route('issues.vote', $voted));
        }

        $this->assertSame(
            [$voted->id, $critical->id, $high->id],
            Issue::byPriority()->pluck('id')->all()
        );
    }

    public function test_board_shows_top_three_then_the_rest_newest_first_for_every_role(): void
    {
        $issues = Issue::factory()->count(5)->sequence(fn ($s) => ['title' => 'Issue number '.$s->index])->create();
        $students = User::factory()->student()->count(3)->create();

        // Issue 0 gets 3 votes, issue 1 gets 2, issue 2 gets 1. Issues 3 and 4 have none.
        foreach ([0 => 3, 1 => 2, 2 => 1] as $i => $votes) {
            foreach ($students->take($votes) as $student) {
                $this->actingAs($student)->post(route('issues.vote', $issues[$i]));
            }
        }

        foreach ([$students[0], User::factory()->staff()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('issues.board'))
                ->assertOk()
                ->assertSeeInOrder(['Top priority', 'Issue number 0', 'Issue number 1', 'Issue number 2',
                    'All other issues', 'Issue number 4', 'Issue number 3']);
        }
    }

    public function test_admin_list_is_ranked_by_votes(): void
    {
        $low = Issue::factory()->create(['title' => 'Fewer votes here']);
        $top = Issue::factory()->create(['title' => 'Most votes here']);
        foreach (User::factory()->student()->count(2)->create() as $student) {
            $this->actingAs($student)->post(route('issues.vote', $top));
        }
        $this->actingAs(User::factory()->student()->create())->post(route('issues.vote', $low));

        $this->actingAs(User::factory()->admin()->create())->get(route('issues.index'))
            ->assertSeeInOrder(['Rank', 'Most votes here', 'Fewer votes here']);
    }

    public function test_with_equal_votes_the_earliest_issue_gets_priority_one(): void
    {
        $first = Issue::factory()->create();
        $second = Issue::factory()->create();
        $third = Issue::factory()->create();

        $this->assertSame([$first->id, $second->id, $third->id], Issue::byPriority()->pluck('id')->all());
    }
}
