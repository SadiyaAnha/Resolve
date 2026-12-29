<?php

namespace Tests\Feature;

use App\Models\DirectMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 22: direct contact. */
class DirectMessageTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $other;
    private User $staff;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->student()->create(['name' => 'Asha Student']);
        $this->other = User::factory()->student()->create(['name' => 'Babu Student']);
        $this->staff = User::factory()->staff()->create(['name' => 'Chitra Staff']);
        $this->admin = User::factory()->admin()->create(['name' => 'Dina Admin']);
    }

    private function send(User $from, User $to, string $body = 'Hello there')
    {
        return $this->actingAs($from)->post(route('messages.store', $to), ['body' => $body]);
    }

    public function test_a_student_can_message_another_student_or_staff(): void
    {
        foreach ([$this->other, $this->staff] as $recipient) {
            $this->send($this->student, $recipient)->assertRedirect(route('messages.show', $recipient).'#newest');
            $this->assertDatabaseHas('direct_messages', [
                'sender_id' => $this->student->id,
                'recipient_id' => $recipient->id,
                'body' => 'Hello there',
                'read_at' => null,
            ]);
        }
    }

    public function test_staff_can_reply_but_not_start_a_conversation(): void
    {
        $this->send($this->staff, $this->student)->assertForbidden();
        $this->actingAs($this->staff)->get(route('messages.show', $this->student))->assertForbidden();

        $this->send($this->student, $this->staff);

        $this->send($this->staff, $this->student, 'I will look at it.')->assertRedirect();
        $this->actingAs($this->student)->get(route('messages.show', $this->staff))->assertSee('I will look at it.');

        // Having one conversation does not open the door to other students.
        $this->send($this->staff, $this->other)->assertForbidden();
    }

    public function test_nobody_can_message_themselves_or_an_admin_and_admins_have_no_inbox(): void
    {
        $this->send($this->student, $this->student)->assertForbidden();
        $this->send($this->student, $this->admin)->assertForbidden();
        $this->send($this->admin, $this->student)->assertForbidden();
        $this->actingAs($this->admin)->get(route('messages.index'))->assertForbidden();

        auth()->logout();
        $this->get(route('messages.index'))->assertRedirect(route('login'));
        $this->assertSame(0, DirectMessage::count());
    }

    public function test_the_message_must_not_be_empty_or_too_long(): void
    {
        foreach (['', '   ', str_repeat('a', 2001)] as $body) {
            $this->send($this->student, $this->other, $body)->assertSessionHasErrors('body');
        }
        $this->assertSame(0, DirectMessage::count());

        $this->send($this->student, $this->other, str_repeat('a', 2000))->assertSessionHasNoErrors();
        $this->assertSame(1, DirectMessage::count());
    }

    public function test_a_conversation_is_private_to_its_two_people(): void
    {
        $this->send($this->student, $this->staff, 'A private question.');

        // Another student opening the same staff member sees their own, empty conversation.
        $this->actingAs($this->other)->get(route('messages.show', $this->staff))->assertOk()->assertDontSee('A private question.');
        $this->actingAs($this->other)->get(route('messages.index'))->assertDontSee('A private question.');
        $this->actingAs($this->other)->get(route('messages.show', $this->student))->assertDontSee('A private question.');
    }

    public function test_opening_a_conversation_marks_only_that_persons_messages_as_read(): void
    {
        $this->send($this->student, $this->staff);
        $this->send($this->other, $this->staff);

        $this->actingAs($this->staff)->get(route('messages.show', $this->student))->assertOk();

        $this->assertSame(1, $this->staff->receivedMessages()->unread()->count());
        $this->assertSame($this->other->id, $this->staff->receivedMessages()->unread()->first()->sender_id);

        // The sender looking at their own message does not mark it as read.
        $this->actingAs($this->other)->get(route('messages.show', $this->staff));
        $this->assertSame(1, $this->staff->receivedMessages()->unread()->count());
    }

    public function test_the_inbox_shows_each_conversation_once_with_its_newest_message_and_unread_count(): void
    {
        $this->send($this->student, $this->staff, 'First message');
        $this->send($this->student, $this->staff, 'Second message');
        $this->send($this->other, $this->staff, 'From someone else');

        $this->actingAs($this->staff)->get(route('messages.index'))
            ->assertOk()
            ->assertSeeInOrder(['Babu Student', 'From someone else', 'Asha Student', 'Second message'])
            ->assertDontSee('First message')
            ->assertViewHas('unread', fn ($unread) => (int) $unread[$this->student->id] === 2 && (int) $unread[$this->other->id] === 1)
            ->assertSee('<span class="count">3<span class="visually-hidden"> unread</span></span>', false); // the badge in the navigation
    }

    public function test_students_can_search_for_people_but_never_find_admins_or_themselves(): void
    {
        $this->actingAs($this->student)->get(route('messages.index', ['search' => 'st']))
            ->assertViewHas('people', fn ($people) => $people->pluck('id')->all() === [$this->other->id, $this->staff->id]);
        $this->get(route('messages.index', ['search' => 'Dina']))->assertSee('Nobody found with that name.');

        // Wildcards are searched for as plain characters, so they do not list everyone.
        foreach (['%', '_', '!'] as $wildcard) {
            $this->get(route('messages.index', ['search' => $wildcard]))->assertSee('Nobody found with that name.');
        }

        $this->actingAs($this->staff)->get(route('messages.index', ['search' => 'st']))
            ->assertViewHas('people', fn ($people) => $people->isEmpty());
    }

    public function test_long_conversations_show_the_newest_messages_first_page_in_reading_order(): void
    {
        foreach (range(1, 51) as $number) {
            $this->student->sentMessages()->create(['recipient_id' => $this->other->id, 'body' => "Message number {$number}."]);
        }

        $this->actingAs($this->student)->get(route('messages.show', $this->other))
            ->assertSeeInOrder(['Older messages', 'Message number 2.', 'Message number 51.'])
            ->assertDontSee('Message number 1.');
        $this->get(route('messages.show', ['user' => $this->other, 'page' => 2]))
            ->assertSee('Message number 1.')
            ->assertSee('Newer messages');
    }

    public function test_message_text_is_escaped(): void
    {
        $this->send($this->student, $this->other, '<script>alert(1)</script>');

        $this->actingAs($this->other)->get(route('messages.show', $this->student))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('<script>alert(1)</script>');
    }

    public function test_the_profile_page_offers_the_message_button_only_when_allowed(): void
    {
        $link = route('messages.show', $this->staff);

        $this->actingAs($this->student)->get(route('profile.show', $this->staff))->assertSee($link, false);
        $this->actingAs($this->staff)->get(route('profile.show', $this->staff))->assertDontSee($link, false);
        $this->actingAs($this->admin)->get(route('profile.show', $this->staff))->assertDontSee($link, false);
    }
}
