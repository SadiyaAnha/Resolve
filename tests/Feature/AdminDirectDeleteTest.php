<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Issue;
use App\Models\Notification;
use App\Models\ResolutionReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Feature 19: admins delete posts and comments directly, with a reason. */
class AdminDirectDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $commenter;
    private Issue $issue;
    private Comment $comment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->commenter = User::factory()->student()->create();
        $this->issue = Issue::factory()->create(['title' => 'Unwanted post']);
        $this->comment = $this->issue->comments()->create(['user_id' => $this->commenter->id, 'body' => 'Unwanted comment.']);
    }

    public function test_an_admin_deletes_an_open_post_and_its_author_is_told_why(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('moderation.posts.destroy', $this->issue), ['reason' => 'This is spam.'])
            ->assertRedirect(route('issues.board'));

        $this->assertModelMissing($this->issue);
        $this->assertModelMissing($this->comment);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->issue->student_id,
            'issue_id' => null,
            'message' => 'Your post was permanently deleted by an administrator. Reason: This is spam.',
        ]);
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_deleting_a_post_removes_its_evidence_picture(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('evidence/photo.jpg', 'picture');
        $this->issue->resolutionReport()->create([
            'staff_id' => User::factory()->staff()->create()->id,
            'problem' => 'a', 'cause' => 'b', 'action_taken' => 'c', 'evidence_path' => 'evidence/photo.jpg',
        ]);

        $this->actingAs($this->admin)->delete(route('moderation.posts.destroy', $this->issue), ['reason' => 'This is spam.']);

        $this->assertSame(0, ResolutionReport::count());
        Storage::disk('local')->assertMissing('evidence/photo.jpg');
    }

    public function test_an_admin_deletes_a_comment_with_its_replies_and_the_post_stays(): void
    {
        $reply = $this->issue->comments()->create(['user_id' => $this->issue->student_id, 'parent_id' => $this->comment->id, 'body' => 'A reply.']);
        $earlier = Notification::create(['user_id' => $this->commenter->id, 'issue_id' => $this->issue->id, 'comment_id' => $this->comment->id, 'message' => 'Your comment has been hidden.']);

        $this->actingAs($this->admin)
            ->delete(route('moderation.comments.destroy', $this->comment), ['reason' => 'Insulting another student.'])
            ->assertRedirect(route('issues.discussion', $this->issue));

        $this->assertModelMissing($this->comment);
        $this->assertModelMissing($reply);
        $this->assertModelExists($this->issue);
        $this->assertNull($earlier->fresh()->destinationFor($this->commenter));
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->commenter->id,
            'message' => 'Your comment was permanently deleted by an administrator. Reason: Insulting another student.',
        ]);
    }

    public function test_the_reason_is_required_and_the_longest_one_reaches_the_author_in_full(): void
    {
        foreach (['', 'abc', str_repeat('a', 181)] as $reason) {
            $this->actingAs($this->admin)
                ->delete(route('moderation.comments.destroy', $this->comment), ['reason' => $reason])
                ->assertSessionHasErrors('reason');
        }
        $this->assertModelExists($this->comment);

        $longest = str_repeat('a', 180);
        $this->delete(route('moderation.comments.destroy', $this->comment), ['reason' => $longest])->assertRedirect();
        $this->assertStringEndsWith($longest, $this->commenter->notifications()->firstOrFail()->message);
    }

    public function test_students_staff_and_guests_cannot_delete(): void
    {
        foreach ([$this->commenter, User::factory()->staff()->create()] as $user) {
            $this->actingAs($user)->delete(route('moderation.posts.destroy', $this->issue), ['reason' => 'Let me in.'])->assertForbidden();
            $this->actingAs($user)->delete(route('moderation.comments.destroy', $this->comment), ['reason' => 'Let me in.'])->assertForbidden();
        }

        auth()->logout();
        $this->delete(route('moderation.posts.destroy', $this->issue))->assertRedirect(route('login'));

        $this->assertModelExists($this->issue);
        $this->assertModelExists($this->comment);
    }

    public function test_a_post_waiting_for_approval_is_not_deleted_this_way(): void
    {
        $pending = Issue::factory()->pendingApproval()->create();

        $this->actingAs($this->admin)
            ->delete(route('moderation.posts.destroy', $pending), ['reason' => 'Not published yet.'])
            ->assertForbidden();
    }

    public function test_only_admins_see_the_menu_on_the_board_and_in_the_discussion(): void
    {
        $resolved = Issue::factory()->create(['status' => Issue::STATUS_RESOLVED]);

        $this->actingAs($this->admin)->get(route('issues.board'))
            ->assertSee(route('moderation.posts.destroy', $this->issue), false)
            ->assertSee(route('moderation.posts.destroy', $resolved), false);
        $this->get(route('issues.discussion', $this->issue))
            ->assertSee(route('moderation.posts.destroy', $this->issue), false)
            ->assertSee(route('moderation.comments.destroy', $this->comment), false);

        foreach ([route('issues.board'), route('issues.discussion', $this->issue)] as $page) {
            $this->actingAs($this->commenter)->get($page)->assertOk()
                ->assertDontSee('delete-dialog', false)
                ->assertDontSee('/moderation/posts/', false);
        }
    }
}
