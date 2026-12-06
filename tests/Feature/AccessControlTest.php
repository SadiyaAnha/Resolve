<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Feature 17: login, role identification and access rules. */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_log_in_and_their_role_is_identified(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'a@campus.test']);

        $this->post('/login', ['email' => 'a@campus.test', 'password' => 'password'])
            ->assertRedirect(route('issues.index'));

        $this->assertAuthenticatedAs($admin);
        $this->assertSame(Role::ADMIN, $admin->role->role_name);
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'a@campus.test']);

        $this->from('/login')
            ->post('/login', ['email' => 'a@campus.test', 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_repeated_login_attempts_are_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'x@campus.test', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'x@campus.test', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_passwords_are_stored_hashed(): void
    {
        $user = User::factory()->create(['password' => 'secret-value']);

        $this->assertNotSame('secret-value', $user->getRawOriginal('password'));
        $this->assertTrue(Hash::check('secret-value', $user->getRawOriginal('password')));
    }

    public function test_guests_cannot_reach_protected_pages(): void
    {
        $this->get('/issues')->assertRedirect('/login');
        $this->get('/notifications')->assertRedirect('/login');
    }

    public function test_only_students_can_open_the_report_form(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get('/issues/create')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/issues/create')->assertForbidden();
        $this->actingAs(User::factory()->student()->create())->get('/issues/create')->assertOk();
    }

    public function test_a_student_cannot_view_another_students_issue(): void
    {
        $issue = Issue::factory()->create();

        $this->actingAs(User::factory()->student()->create())
            ->get(route('issues.show', $issue))
            ->assertForbidden();
    }

    public function test_the_issue_list_only_shows_what_the_user_may_see(): void
    {
        $student = User::factory()->student()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        $mine = Issue::factory()->for($student, 'student')->create(['title' => 'Mine and assigned']);
        $other = Issue::factory()->create(['title' => 'Someone else issue']);
        $mine->assignments()->create(['staff_id' => $staff->id, 'assigned_by' => $admin->id, 'assigned_at' => now()]);

        $this->actingAs($student)->get('/issues')->assertSee($mine->title)->assertDontSee($other->title);
        $this->actingAs($staff)->get('/issues')->assertSee($mine->title)->assertDontSee($other->title);
        $this->actingAs($admin)->get('/issues')->assertSee($mine->title)->assertSee($other->title);
    }
}
