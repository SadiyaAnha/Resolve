<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscussionTest extends TestCase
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

    public function test_everyone_can_read_the_discussion_and_board_links_to_it(): void
    {
        $issue = Issue::factory()->create();
        foreach ([User::factory()->student()->create(), User::factory()->staff()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('issues.discussion', $issue))->assertOk()->assertSee('Discussion');
            $this->actingAs($user)->get(route('issues.board'))->assertSee(route('issues.discussion', $issue));
        }
    }

    public function test_any_student_can_comment_reply_and_like(): void
    {
        $issue = Issue::factory()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post(route('issues.comments.store', $issue), ['body' => 'Same problem here'])->assertRedirect();
        $comment = Comment::firstOrFail();

        $this->actingAs($issue->student)->post(route('issues.comments.store', $issue), ['body' => 'Thanks', 'parent_id' => $comment->id]);
        $this->assertSame($comment->id, Comment::latest('id')->first()->parent_id);

        $this->actingAs($issue->student)->post(route('comments.like', $comment));
        $this->assertSame(1, $comment->likes()->count());
        $this->actingAs($issue->student)->post(route('comments.like', $comment));
        $this->assertSame(0, $comment->likes()->count());

        $this->actingAs($student)->get(route('issues.discussion', $issue))
            ->assertSeeInOrder(['Same problem here', 'Thanks']);
    }

    public function test_staff_can_only_take_part_after_being_assigned_to_that_issue(): void
    {
        $issue = Issue::factory()->create();
        $other = Issue::factory()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post(route('issues.comments.store', $issue), ['body' => 'Before assignment'])->assertForbidden();

        $this->assign($issue, $staff);
        $this->actingAs($staff)->post(route('issues.comments.store', $issue), ['body' => 'On it'])->assertRedirect();

        // Staff assigned elsewhere cannot join this discussion.
        $this->assign($other, User::factory()->staff()->create());
        $this->actingAs($staff)->post(route('issues.comments.store', $other), ['body' => 'Not mine'])->assertForbidden();

        $this->assertSame(['On it'], Comment::pluck('body')->all());
        $this->actingAs($staff)->get(route('issues.discussion', $issue))->assertSee('Assigned staff');
    }

    public function test_unassigned_staff_and_admin_cannot_like_and_admin_cannot_comment(): void
    {
        $issue = Issue::factory()->create();
        $comment = $issue->comments()->create(['user_id' => $issue->student_id, 'body' => 'Hello']);

        $this->actingAs(User::factory()->staff()->create())->post(route('comments.like', $comment))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('comments.like', $comment))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('issues.comments.store', $issue), ['body' => 'x'])->assertForbidden();
    }

    public function test_reply_must_belong_to_the_same_issue(): void
    {
        $issue = Issue::factory()->create();
        $elsewhere = Issue::factory()->create();
        $foreign = $elsewhere->comments()->create(['user_id' => $elsewhere->student_id, 'body' => 'Other']);

        $this->actingAs(User::factory()->student()->create())
            ->post(route('issues.comments.store', $issue), ['body' => 'Reply', 'parent_id' => $foreign->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_only_the_author_can_delete_a_comment_and_its_replies_go_with_it(): void
    {
        $issue = Issue::factory()->create();
        $author = User::factory()->student()->create();
        $comment = $issue->comments()->create(['user_id' => $author->id, 'body' => 'Mine']);
        $issue->comments()->create(['user_id' => $issue->student_id, 'parent_id' => $comment->id, 'body' => 'A reply']);

        $this->actingAs($issue->student)->delete(route('comments.destroy', $comment))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->delete(route('comments.destroy', $comment))->assertForbidden();

        $deleteForm = 'action="'.route('comments.destroy', $comment).'"';
        $this->actingAs($author)->get(route('issues.discussion', $issue))->assertSee($deleteForm, false);
        $this->actingAs($issue->student)->get(route('issues.discussion', $issue))->assertDontSee($deleteForm, false);

        $this->actingAs($author)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertSame(0, Comment::count());
    }
}
