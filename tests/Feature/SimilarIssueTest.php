<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\User;
use App\Services\SimilarIssueFinder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 3: keyword matching and the student's "is it one of these?" step. */
class SimilarIssueTest extends TestCase
{
    use RefreshDatabase;

    private function projectorIssue(array $overrides = []): Issue
    {
        return Issue::factory()->create(array_merge([
            'title' => 'Projector not working',
            'description' => 'The projector in room 301 will not turn on.',
        ], $overrides));
    }

    private function find(string $title, string $description, array $options = [])
    {
        return app(SimilarIssueFinder::class)->find(
            $title,
            $description,
            $options['category'] ?? null,
            $options['includeResolved'] ?? false,
            $options['exceptId'] ?? null,
            $options['includeUnapproved'] ?? false,
        );
    }

    public function test_keywords_drop_filler_and_trim_plurals_and_endings(): void
    {
        $keywords = app(SimilarIssueFinder::class)->keywords('Lights flickering', "Wi-Fi isn't working");

        $this->assertSame(['light', 'flicker', 'wifi', 'work'], $keywords);
    }

    public function test_an_issue_that_shares_keywords_is_found(): void
    {
        $existing = $this->projectorIssue();

        $found = $this->find('Projector flickering', 'The projector in room 301 flickers and will not turn on.');

        $this->assertSame([$existing->id], $found->pluck('id')->all());
        $this->assertContains('projector', $found->first()->shared_keywords);
    }

    public function test_an_unrelated_issue_is_not_found(): void
    {
        $this->projectorIssue();

        $this->assertTrue($this->find('Broken chair', 'The chair leg is broken.')->isEmpty());
    }

    public function test_one_shared_keyword_is_not_enough(): void
    {
        $this->projectorIssue();

        $this->assertTrue($this->find('Ceiling leak', 'Ceiling projector leak')->isEmpty());
    }

    public function test_pending_and_rejected_issues_are_never_suggested(): void
    {
        $this->projectorIssue(['approval_status' => Issue::APPROVAL_PENDING]);
        $this->projectorIssue(['approval_status' => Issue::APPROVAL_REJECTED]);

        $this->assertTrue($this->find('Projector flickering', 'The projector in room 301 flickers and will not turn on.')->isEmpty());
    }

    public function test_resolved_issues_are_only_included_when_asked(): void
    {
        $this->projectorIssue(['status' => Issue::STATUS_RESOLVED]);
        $title = 'Projector flickering';
        $text = 'The projector in room 301 flickers and will not turn on.';

        $this->assertTrue($this->find($title, $text)->isEmpty());
        $this->assertCount(1, $this->find($title, $text, ['includeResolved' => true]));
    }

    public function test_an_issue_can_be_left_out_of_its_own_results(): void
    {
        $existing = $this->projectorIssue();

        $this->assertTrue($this->find($existing->title, $existing->description, ['exceptId' => $existing->id])->isEmpty());
    }

    public function test_posting_something_similar_shows_suggestions_instead_of_saving(): void
    {
        $this->projectorIssue();
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->followingRedirects()
            ->post('/issues', [
                'title' => 'Projector flickering',
                'description' => 'The projector in room 301 flickers and will not turn on.',
                'location_details' => 'Building 4, Room 301',
            ])
            ->assertSee('Is it one of these?')
            ->assertSee('Projector not working')
            ->assertSee('Submit anyway');

        $this->assertSame(1, Issue::count());
    }

    public function test_the_student_can_submit_anyway(): void
    {
        $this->projectorIssue();
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post('/issues', [
            'title' => 'Projector flickering',
            'description' => 'The projector in room 301 flickers and will not turn on.',
            'location_details' => 'Building 4, Room 301',
            'not_a_duplicate' => 1,
        ])->assertRedirect();

        $this->assertSame(2, Issue::count());
        $this->assertSame(Issue::APPROVAL_PENDING, Issue::latest('id')->first()->approval_status);
    }

    public function test_same_issue_adds_one_vote_and_creates_no_duplicate(): void
    {
        $existing = $this->projectorIssue();
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post(route('issues.same.store', $existing))->assertRedirect(route('issues.board'));
        $this->actingAs($student)->post(route('issues.same.store', $existing))->assertRedirect(route('issues.board'));

        $this->assertSame(1, $existing->votes()->count());
        $this->assertSame(1, Issue::count());
    }

    public function test_same_issue_is_refused_for_your_own_or_unapproved_issues(): void
    {
        $student = User::factory()->student()->create();
        $own = Issue::factory()->for($student, 'student')->create();
        $pending = Issue::factory()->pendingApproval()->create();

        $this->actingAs($student)->post(route('issues.same.store', $own))->assertForbidden();
        $this->actingAs($student)->post(route('issues.same.store', $pending))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('issues.same.store', $own))->assertForbidden();
    }

    public function test_the_admin_review_list_includes_other_pending_and_rejected_issues(): void
    {
        $pending = $this->projectorIssue(['approval_status' => Issue::APPROVAL_PENDING]);
        $rejected = $this->projectorIssue(['approval_status' => Issue::APPROVAL_REJECTED]);

        $found = $this->find(
            'Projector flickering',
            'The projector in room 301 flickers and will not turn on.',
            ['includeResolved' => true, 'includeUnapproved' => true]
        );

        $this->assertEqualsCanonicalizing([$pending->id, $rejected->id], $found->pluck('id')->all());
    }

    public function test_short_posts_with_the_same_title_are_similar(): void
    {
        $first = Issue::factory()->create(['title' => 'Zombies', 'description' => 'Zombies in the auditorium']);
        $second = Issue::factory()->create(['title' => 'Zombies', 'description' => 'Zombies in the courtyard']);

        $found = $this->find('More Zombies', 'There are zombies in the bathroom');

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $found->pluck('id')->all());
    }

    public function test_sharing_only_one_title_word_is_not_enough(): void
    {
        Issue::factory()->create(['title' => 'Broken projector', 'description' => 'The projector lamp does not light.']);

        $this->assertTrue($this->find('Broken chair', 'The chair leg snapped.')->isEmpty());
    }
}