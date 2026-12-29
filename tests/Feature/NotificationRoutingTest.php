<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Issue;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 19: where the "hidden" and "deleted" notifications lead. */
class NotificationRoutingTest extends TestCase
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
        $this->commenter = User::factory()->staff()->create();
        $this->issue = Issue::factory()->create();
        $this->comment = $this->issue->comments()->create(['user_id' => $this->commenter->id, 'body' => 'Rude words.']);
    }

    /** Reports the post or comment and lets the admin hide it, as in the real flow. */
    private function hide(Issue|Comment $target): void
    {
        $report = ContentReport::create([
            'reporter_id' => User::factory()->student()->create()->id,
            'issue_id' => $this->issue->id,
            'comment_id' => $target instanceof Comment ? $target->id : null,
        ]);

        $this->actingAs($this->admin)
            ->post(route('moderation.reports.hide', $report), ['reason' => 'Against the rules.'])
            ->assertRedirect();
    }

    private function open(User $user, string $message)
    {
        $note = Notification::where('user_id', $user->id)->where('message', $message)->firstOrFail();

        return $this->actingAs($user)->post(route('notifications.open', $note->id));
    }

    public function test_a_hidden_comment_notification_leads_to_the_comment_in_the_discussion(): void
    {
        $this->hide($this->comment);

        $this->actingAs($this->commenter)->get(route('notifications.index'))->assertSee('>Open</button>', false);
        $this->open($this->commenter, 'Your comment has been hidden.')
            ->assertRedirect(route('issues.discussion', $this->issue).'#comment-'.$this->comment->id);

        $this->get(route('issues.discussion', $this->issue))->assertOk()->assertSee('Rude words.');
    }

    public function test_a_hidden_comment_notification_leads_nowhere_when_the_post_is_hidden_too(): void
    {
        $this->hide($this->comment);
        $this->hide($this->issue);

        $this->actingAs($this->commenter)->get(route('notifications.index'))
            ->assertSee('Your comment has been hidden.')
            ->assertDontSee('>Open</button>', false);
        $this->open($this->commenter, 'Your comment has been hidden.')->assertRedirect(route('notifications.index'));
    }

    public function test_a_hidden_post_notification_leads_to_the_hidden_post(): void
    {
        $this->hide($this->issue);

        $this->open($this->issue->student, 'Your post has been hidden.')->assertRedirect(route('issues.show', $this->issue));
        $this->get(route('issues.show', $this->issue))->assertOk()->assertSee('Your post has been hidden');
    }

    public function test_a_deleted_post_notification_does_not_link_anywhere(): void
    {
        $this->hide($this->issue);
        $this->actingAs($this->admin)->delete(route('moderation.hidden.posts.delete', $this->issue))->assertRedirect();

        $this->actingAs($this->issue->student)->get(route('notifications.index'))
            ->assertSee('Your post was permanently deleted')
            ->assertDontSee('>Open</button>', false);
    }
}
