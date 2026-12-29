<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\IssueDraft;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IssueDraftTest extends TestCase
{
    use RefreshDatabase;

    private const FIELDS = [
        'title' => 'Broken projector',
        'location_details' => 'Building 2, room 204',
        'category_text' => 'IT',
        'description' => 'The projector does not turn on at all.',
    ];

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->create();
    }

    public function test_saving_a_draft_creates_no_issue_or_notification(): void
    {
        $this->actingAs($this->student)
            ->post(route('issues.drafts.store'), self::FIELDS)
            ->assertRedirect(route('issues.create'));

        $this->assertDatabaseHas('issue_drafts', self::FIELDS + ['student_id' => $this->student->id]);
        $this->assertSame(0, Issue::count());
        $this->assertSame(0, Notification::count());
    }

    public function test_panel_shows_only_the_title(): void
    {
        $this->student->issueDrafts()->create(self::FIELDS);

        $this->actingAs($this->student)->get(route('issues.create'))
            ->assertSee('Broken projector')
            ->assertSee('Continue writing')
            ->assertDontSee('The projector does not turn on at all.');
    }

    public function test_drafts_without_a_title_get_a_stand_in(): void
    {
        $this->actingAs($this->student)
            ->post(route('issues.drafts.store'), ['title' => '', 'description' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame('Empty', IssueDraft::sole()->heading());
        $this->get(route('issues.create'))->assertSee('Empty');
        $this->assertSame('Untitled', (new IssueDraft(['description' => 'Leak']))->heading());
    }

    public function test_continue_writing_fills_the_form(): void
    {
        $draft = $this->student->issueDrafts()->create(self::FIELDS);

        $response = $this->actingAs($this->student)->get(route('issues.create', ['draft' => $draft->id]));

        foreach (['title', 'location_details', 'category_text'] as $field) {
            $response->assertSee('value="'.self::FIELDS[$field].'"', false);
        }
        $response->assertSee(self::FIELDS['description'].'</textarea>', false);
    }

    public function test_saving_a_continued_draft_updates_it(): void
    {
        $draft = $this->student->issueDrafts()->create(self::FIELDS);

        $this->actingAs($this->student)
            ->post(route('issues.drafts.store'), ['draft_id' => $draft->id, 'title' => 'New title'] + self::FIELDS);

        $this->assertSame('New title', IssueDraft::sole()->title);
    }

    public function test_draft_is_removed_only_once_it_is_submitted_successfully(): void
    {
        $draft = $this->student->issueDrafts()->create(self::FIELDS);
        $this->actingAs($this->student);

        $this->post(route('issues.store'), ['draft_id' => $draft->id, 'title' => ''] + self::FIELDS)
            ->assertSessionHasErrors('title');
        $this->assertModelExists($draft);

        $this->post(route('issues.store'), ['draft_id' => $draft->id] + self::FIELDS)->assertSessionHasNoErrors();
        $this->assertModelMissing($draft);
        $this->assertSame(1, Issue::count());
    }

    public function test_student_can_delete_a_draft(): void
    {
        $draft = $this->student->issueDrafts()->create(self::FIELDS);

        $this->actingAs($this->student)->delete(route('issues.drafts.destroy', $draft->id))
            ->assertRedirect(route('issues.create'));

        $this->assertModelMissing($draft);
    }

    public function test_another_students_draft_cannot_be_read_changed_or_deleted(): void
    {
        $draft = $this->student->issueDrafts()->create(self::FIELDS);
        $this->actingAs(User::factory()->create());

        $this->get(route('issues.create'))->assertDontSee('Broken projector');
        $this->get(route('issues.create', ['draft' => $draft->id]))->assertNotFound();
        $this->delete(route('issues.drafts.destroy', $draft->id))->assertNotFound();
        $this->post(route('issues.drafts.store'), ['draft_id' => $draft->id, 'title' => 'Hijacked']);
        $this->post(route('issues.store'), ['draft_id' => $draft->id] + self::FIELDS);

        $this->assertSame('Broken projector', $draft->fresh()->title);
    }

    public function test_staff_and_admins_cannot_save_drafts(): void
    {
        foreach ([User::factory()->staff()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->post(route('issues.drafts.store'), self::FIELDS)->assertForbidden();
        }
    }
}
