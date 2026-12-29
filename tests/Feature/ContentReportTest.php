<?php

namespace Tests\Feature;

use App\Models\ContentReport;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 17: reporting posts and comments, and the admin's Moderation > Reports. */
class ContentReportTest extends TestCase
{
    use RefreshDatabase;

    /** What the reporter writes in the overlay (Feature 19). */
    private const DETAILS = ['title' => 'Fake issue', 'description' => 'This room does not even exist on campus.'];

    private User $admin;
    private User $author;   // wrote the post and the comment
    private User $student;  // reports things
    private User $staff;
    private Issue $issue;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->author = User::factory()->student()->create();
        $this->student = User::factory()->student()->create();
        $this->staff = User::factory()->staff()->create();

        $this->issue = Issue::factory()->create([
            'student_id' => $this->author->id,
            'title' => 'Reportable post title',
            'description' => 'A long unique description of the post.',
        ]);
    }

    private function comment(array $overrides = [])
    {
        return $this->issue->comments()->create(array_merge([
            'user_id' => $this->author->id,
            'body' => 'A comment someone dislikes.',
        ], $overrides));
    }

    private function report(User $reporter, $target = null): ContentReport
    {
        $target ??= $this->issue;

        return ContentReport::create([
            'reporter_id' => $reporter->id,
            'issue_id' => $target instanceof Issue ? $target->id : $target->issue_id,
            'comment_id' => $target instanceof Issue ? null : $target->id,
        ]);
    }

    // ---- Reporting ----

    public function test_a_student_can_report_a_post_and_the_admins_are_notified(): void
    {
        $this->actingAs($this->student)
            ->post(route('issues.flag.store', $this->issue), self::DETAILS)
            ->assertRedirect(route('issues.discussion', $this->issue));

        $this->assertDatabaseHas('content_reports', [
            'reporter_id' => $this->student->id,
            'issue_id' => $this->issue->id,
            'comment_id' => null,
            'status' => ContentReport::STATUS_PENDING,
        ]);
        $this->assertStringContainsString('reported issue', $this->admin->notifications()->firstOrFail()->message);
    }

    public function test_staff_can_report_a_post(): void
    {
        $this->actingAs($this->staff)->post(route('issues.flag.store', $this->issue), self::DETAILS)->assertRedirect();

        $this->assertSame(1, ContentReport::count());
    }

    public function test_a_comment_can_be_reported(): void
    {
        $comment = $this->comment();

        $this->actingAs($this->staff)
            ->post(route('comments.flag.store', $comment), self::DETAILS)
            ->assertRedirect();

        $this->assertDatabaseHas('content_reports', [
            'reporter_id' => $this->staff->id,
            'issue_id' => $this->issue->id,
            'comment_id' => $comment->id,
        ]);
        $this->assertStringContainsString('reported a comment', $this->admin->notifications()->firstOrFail()->message);
    }

    public function test_you_cannot_report_your_own_post_or_comment(): void
    {
        $comment = $this->comment();

        $this->actingAs($this->author)->post(route('issues.flag.store', $this->issue), self::DETAILS)->assertForbidden();
        $this->actingAs($this->author)->post(route('comments.flag.store', $comment), self::DETAILS)->assertForbidden();

        $this->assertSame(0, ContentReport::count());
    }

    public function test_each_item_can_only_be_reported_once_by_the_same_person(): void
    {
        $this->actingAs($this->student)->post(route('issues.flag.store', $this->issue), self::DETAILS)->assertRedirect();
        $this->actingAs($this->student)->post(route('issues.flag.store', $this->issue), self::DETAILS)->assertForbidden();

        $this->assertSame(1, ContentReport::count());

        // Someone else can still report it.
        $this->actingAs($this->staff)->post(route('issues.flag.store', $this->issue), self::DETAILS)->assertRedirect();
        $this->assertSame(2, ContentReport::count());
    }

    public function test_admins_and_guests_cannot_report(): void
    {
        $this->actingAs($this->admin)->post(route('issues.flag.store', $this->issue), self::DETAILS)->assertForbidden();

        auth()->logout();
        $this->post(route('issues.flag.store', $this->issue), self::DETAILS)->assertRedirect(route('login'));
    }

    public function test_pending_and_hidden_posts_cannot_be_reported(): void
    {
        $pending = Issue::factory()->pendingApproval()->create();
        $hidden = Issue::factory()->create(); $hidden->forceFill(['hidden_at' => now(), 'hidden_reason' => 'Already hidden.'])->save();

        $this->actingAs($this->student)->post(route('issues.flag.store', $pending), self::DETAILS)->assertForbidden();
        $this->actingAs($this->student)->post(route('issues.flag.store', $hidden), self::DETAILS)->assertForbidden();
    }

    public function test_the_discussion_page_shows_report_buttons_to_students_and_staff_only(): void
    {
        $this->comment();

        $this->actingAs($this->student)->get(route('issues.discussion', $this->issue))
            ->assertOk()
            ->assertSee(route('issues.flag.store', $this->issue), false);

        $this->actingAs($this->admin)->get(route('issues.discussion', $this->issue))
            ->assertOk()
            ->assertDontSee(route('issues.flag.store', $this->issue), false);

        // The author sees no report button for their own post.
        $this->actingAs($this->author)->get(route('issues.discussion', $this->issue))
            ->assertDontSee(route('issues.flag.store', $this->issue), false);
    }

    // ---- The admin's Reports section ----

    public function test_only_admins_can_open_moderation(): void
    {
        $report = $this->report($this->student);

        foreach ([$this->student, $this->staff] as $user) {
            $this->actingAs($user)->get(route('moderation.reports.index'))->assertForbidden();
            $this->actingAs($user)->get(route('moderation.reports.show', $report))->assertForbidden();
            $this->actingAs($user)->post(route('moderation.reports.hide', $report), ['reason' => 'Not allowed.'])->assertForbidden();
            $this->actingAs($user)->post(route('moderation.reports.ignore', $report), ['reason' => 'Not allowed.'])->assertForbidden();
        }
    }

    public function test_the_reports_list_shows_waiting_reports(): void
    {
        $this->report($this->student);

        $this->actingAs($this->admin)->get(route('moderation.reports.index'))
            ->assertOk()
            ->assertSee('Reportable post title')
            ->assertSee($this->student->name)
            ->assertSee('Review');
    }

    public function test_a_post_report_shows_who_when_the_post_and_a_link(): void
    {
        $report = $this->report($this->staff);

        $this->actingAs($this->admin)->get(route('moderation.reports.show', $report))
            ->assertOk()
            ->assertSee($this->staff->name)
            ->assertSee('Staff')
            ->assertSee($report->created_at->format('j M Y, g:i a'))
            ->assertSee('Reportable post title')
            ->assertSee('A long unique description of the post.')
            ->assertSee(route('issues.discussion', $this->issue), false)
            ->assertSee('Hide post')
            ->assertSee('Ignore report');
    }

    public function test_a_comment_report_shows_only_the_comment(): void
    {
        $comment = $this->comment(['body' => 'This exact comment text is reported.']);
        $report = $this->report($this->student, $comment);

        $this->actingAs($this->admin)->get(route('moderation.reports.show', $report))
            ->assertOk()
            ->assertSee('This exact comment text is reported.')
            ->assertDontSee('A long unique description of the post.')
            ->assertSee(route('issues.discussion', $this->issue).'#comment-'.$comment->id, false)
            ->assertSee('Hide comment');
    }

    // ---- Hiding a post ----

    public function test_hiding_needs_a_reason(): void
    {
        $report = $this->report($this->student);

        $this->actingAs($this->admin)
            ->post(route('moderation.reports.hide', $report), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertFalse($this->issue->fresh()->isHidden());
        $this->assertTrue($report->fresh()->isPending());
    }

    public function test_hiding_a_post_keeps_it_visible_to_its_author_and_admins_only(): void
    {
        $report = $this->report($this->student);
        $other = $this->report($this->staff);

        $this->actingAs($this->admin)
            ->post(route('moderation.reports.hide', $report), ['reason' => 'It is fake.'])
            ->assertRedirect(route('moderation.reports.index'));

        $issue = $this->issue->fresh();
        $this->assertTrue($issue->isHidden());
        $this->assertSame('It is fake.', $issue->hidden_reason);
        $this->assertSame($this->admin->id, $issue->hidden_by);
        $this->assertDatabaseHas('notifications', ['user_id'=>$this->author->id,'message'=>'Your post has been hidden.']);

        // Both reports about this post were answered by the one decision.
        $this->assertSame(ContentReport::STATUS_HIDDEN, $report->fresh()->status);
        $this->assertSame(ContentReport::STATUS_HIDDEN, $other->fresh()->status);

        // Students and staff: gone from the board and their lists, and the pages are closed.
        $this->actingAs($this->student)->get(route('issues.board'))->assertDontSee('Reportable post title');
        $this->actingAs($this->student)->get(route('issues.discussion', $issue))->assertNotFound();
        $this->actingAs($this->staff)->get(route('issues.discussion', $issue))->assertNotFound();
        $this->actingAs($this->author)->get(route('issues.show', $issue))->assertOk()->assertSee('Your post has been hidden')->assertSee('It is fake.');
        $this->actingAs($this->author)->get(route('issues.index'))->assertSee('Reportable post title')->assertSee('Hidden');

        // Admin: can still open it, sees the Hidden tag and the reason.
        $this->actingAs($this->admin)->get(route('issues.discussion', $issue))
            ->assertOk()
            ->assertSee('Hidden')
            ->assertSee('It is fake.')
            ->assertSee('is-hidden-content', false);
        $this->actingAs($this->admin)->get(route('issues.show', $issue))
            ->assertOk()
            ->assertSee('It is fake.');

        // Hidden posts are not on the admin's ranked lists either.
        $this->actingAs($this->admin)->get(route('issues.board'))->assertDontSee('Reportable post title');
    }

    public function test_a_hidden_post_cannot_be_voted_on_or_discussed(): void
    {
        $this->issue->forceFill(['hidden_at' => now(), 'hidden_reason' => 'Hidden.'])->save();

        $this->actingAs($this->student)->post(route('issues.vote', $this->issue))->assertForbidden();
        $this->actingAs($this->student)
            ->post(route('issues.comments.store', $this->issue), ['body' => 'Can I still comment?'])
            ->assertForbidden();
    }

    // ---- Hiding a comment ----

    public function test_hiding_a_comment_removes_it_and_its_replies_for_students_and_staff(): void
    {
        $comment = $this->comment(['body' => 'Hideable comment text.']);
        $this->comment(['body' => 'A reply under it.', 'parent_id' => $comment->id, 'user_id' => $this->student->id]);
        $this->comment(['body' => 'An unrelated comment.', 'user_id' => $this->staff->id]);
        $report = $this->report($this->staff, $comment);

        $this->actingAs($this->admin)
            ->post(route('moderation.reports.hide', $report), ['reason' => 'Rude language.'])
            ->assertRedirect(route('moderation.reports.index'));

        $this->assertTrue($comment->fresh()->isHidden());
        $this->assertDatabaseHas('notifications', ['user_id'=>$this->author->id,'message'=>'Your comment has been hidden.']);

        foreach ([$this->student, $this->staff] as $user) {
            $this->actingAs($user)->get(route('issues.discussion', $this->issue))
                ->assertOk()
                ->assertDontSee('Hideable comment text.')
                ->assertDontSee('A reply under it.')
                ->assertSee('An unrelated comment.')
                ->assertSee('1 comment');
        }

        $this->actingAs($this->author)->get(route('issues.discussion', $this->issue))
            ->assertOk()->assertSee('Hideable comment text.')->assertSee('Hidden');

        $this->actingAs($this->admin)->get(route('issues.discussion', $this->issue))
            ->assertOk()
            ->assertSee('Hideable comment text.')
            ->assertSee('A reply under it.')
            ->assertSee('Hidden')
            ->assertSee('Rude language.');
    }

    public function test_a_hidden_comment_cannot_be_liked_replied_to_or_deleted_by_its_author(): void
    {
        $comment = $this->comment();
        $comment->forceFill(['hidden_at' => now(), 'hidden_reason' => 'Hidden.'])->save();

        $this->actingAs($this->student)->post(route('comments.like', $comment))->assertNotFound();
        $this->actingAs($this->student)
            ->post(route('issues.comments.store', $this->issue), ['body' => 'Replying to it.', 'parent_id' => $comment->id])
            ->assertSessionHasErrors('parent_id');
        $this->actingAs($this->author)->delete(route('comments.destroy', $comment))->assertForbidden();

        $this->assertModelExists($comment);
    }

    // ---- Ignoring ----

    public function test_ignoring_needs_a_reason_and_leaves_the_content_visible(): void
    {
        $report = $this->report($this->student);

        $this->actingAs($this->admin)
            ->post(route('moderation.reports.ignore', $report), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->admin)
            ->post(route('moderation.reports.ignore', $report), ['reason' => 'Looks like a genuine issue.'])
            ->assertRedirect(route('moderation.reports.index'));

        $report->refresh();
        $this->assertSame(ContentReport::STATUS_IGNORED, $report->status);
        $this->assertSame('Looks like a genuine issue.', $report->review_note);
        $this->assertSame($this->admin->id, $report->reviewed_by);
        $this->assertFalse($this->issue->fresh()->isHidden());

        $this->actingAs($this->student)->get(route('issues.discussion', $this->issue))->assertOk();

        // The same person cannot report it again.
        $this->actingAs($this->student)->post(route('issues.flag.store', $this->issue), self::DETAILS)->assertForbidden();
    }

    public function test_a_report_can_only_be_decided_once(): void
    {
        $report = $this->report($this->student);

        $this->actingAs($this->admin)->post(route('moderation.reports.ignore', $report), ['reason' => 'Fine as it is.'])->assertRedirect();

        $this->actingAs($this->admin)->post(route('moderation.reports.hide', $report), ['reason' => 'Changed my mind.'])->assertForbidden();
        $this->assertFalse($this->issue->fresh()->isHidden());
    }

    public function test_reviewed_reports_move_to_the_reviewed_tab(): void
    {
        $report = $this->report($this->student);
        $this->actingAs($this->admin)->post(route('moderation.reports.ignore', $report), ['reason' => 'Fine as it is.']);

        $this->actingAs($this->admin)->get(route('moderation.reports.index'))->assertDontSee('Reportable post title');
        $this->actingAs($this->admin)->get(route('moderation.reports.index', ['tab' => 'reviewed']))
            ->assertOk()
            ->assertSee('Reportable post title')
            ->assertSee('Ignored');
    }

    public function test_the_admin_nav_has_a_moderation_link_with_a_count(): void
    {
        $this->report($this->student);

        $this->actingAs($this->admin)->get(route('issues.board'))
            ->assertSee(route('moderation.reports.index'), false);

        $this->actingAs($this->student)->get(route('issues.board'))
            ->assertDontSee(route('moderation.reports.index'), false);
    }
}