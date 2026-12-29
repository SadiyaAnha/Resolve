<?php

namespace Tests\Feature;

use App\Models\ContentReport;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 19: the report overlay's title and description, and where admins read them. */
class ReportOverlayTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;
    private Issue $issue;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->student = User::factory()->student()->create();
        $this->issue = Issue::factory()->create();
    }

    private function details(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Fake issue',
            'description' => 'This room does not even exist on campus.',
            'overlay_key' => 'post-'.$this->issue->id,
        ], $overrides);
    }

    public function test_the_title_and_description_are_saved_for_posts_and_comments(): void
    {
        $comment = $this->issue->comments()->create(['user_id' => $this->issue->student_id, 'body' => 'Rude words.']);

        $this->actingAs($this->student)->post(route('issues.flag.store', $this->issue), $this->details())->assertRedirect();
        $this->actingAs($this->student)
            ->post(route('comments.flag.store', $comment), $this->details(['title' => 'Rude comment']))
            ->assertRedirect();

        $this->assertDatabaseHas('content_reports', ['comment_id' => null, 'title' => 'Fake issue', 'description' => 'This room does not even exist on campus.']);
        $this->assertDatabaseHas('content_reports', ['comment_id' => $comment->id, 'title' => 'Rude comment']);
    }

    public function test_the_title_and_description_are_required_and_limited(): void
    {
        $invalid = [
            'title' => ['', 'ab', str_repeat('a', 121)],
            'description' => ['', 'too short', str_repeat('a', 1001)],
        ];

        foreach ($invalid as $field => $values) {
            foreach ($values as $value) {
                $this->actingAs($this->student)
                    ->post(route('issues.flag.store', $this->issue), $this->details([$field => $value]))
                    ->assertSessionHasErrors($field);
            }
        }

        $this->assertSame(0, ContentReport::count());
    }

    public function test_the_overlay_opens_again_with_the_text_after_an_error(): void
    {
        $page = route('issues.discussion', $this->issue);

        $this->actingAs($this->student)->from($page)
            ->post(route('issues.flag.store', $this->issue), $this->details(['description' => 'short']))
            ->assertRedirect($page);

        $this->get($page)
            ->assertSee('data-reopen="post-'.$this->issue->id.'"', false)
            ->assertSee('value="Fake issue"', false)
            ->assertSee('Please give a little more detail');
    }

    public function test_only_people_who_can_report_get_the_overlay(): void
    {
        $this->actingAs($this->student)->get(route('issues.discussion', $this->issue))->assertSee('id="report-dialog"', false);
        $this->actingAs($this->admin)->get(route('issues.discussion', $this->issue))->assertDontSee('id="report-dialog"', false);
    }

    public function test_admins_read_the_details_on_the_report_and_on_the_hidden_page(): void
    {
        $this->actingAs($this->student)->post(route('issues.flag.store', $this->issue), $this->details());
        $report = ContentReport::firstOrFail();

        $this->actingAs($this->admin)->get(route('moderation.reports.index'))->assertSee('Problem: Fake issue');
        $this->get(route('moderation.reports.show', $report))
            ->assertSee('Fake issue')
            ->assertSee('This room does not even exist on campus.');

        $this->post(route('moderation.reports.hide', $report), ['reason' => 'It is fake.']);

        $this->get(route('moderation.hidden.posts.show', $this->issue))
            ->assertOk()
            ->assertSee('Fake issue')
            ->assertSee('This room does not even exist on campus.')
            ->assertSee($this->student->name);
    }

    public function test_a_hidden_comment_page_shows_only_the_reports_about_that_comment(): void
    {
        $comment = $this->issue->comments()->create(['user_id' => $this->issue->student_id, 'body' => 'Rude words.']);
        $this->actingAs($this->student)->post(route('issues.flag.store', $this->issue), $this->details(['title' => 'About the post']));
        $this->actingAs($this->student)->post(route('comments.flag.store', $comment), $this->details(['title' => 'About the comment']));
        $comment->forceFill(['hidden_at' => now(), 'hidden_reason' => 'Rude.'])->save();

        $this->actingAs($this->admin)->get(route('moderation.hidden.comments.show', $comment))
            ->assertOk()
            ->assertSee('About the comment')
            ->assertDontSee('About the post');
    }

    public function test_reports_filed_before_the_overlay_existed_still_open(): void
    {
        $report = ContentReport::create(['reporter_id' => $this->student->id, 'issue_id' => $this->issue->id]);

        $this->actingAs($this->admin)->get(route('moderation.reports.show', $report))
            ->assertOk()
            ->assertSee('No details were given with this report.');
    }
}
