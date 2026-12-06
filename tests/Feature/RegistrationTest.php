<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_sign_up_page_is_shown(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create account');
    }

    public function test_user_can_sign_up_as_student_or_staff(): void
    {
        foreach ([Role::STUDENT, Role::STAFF] as $i => $role) {
            $this->post('/register', [
                'name' => 'User '.$i,
                'email' => "user{$i}@campus.test",
                'password' => 'abcd',
                'password_confirmation' => 'abcd',
                'role' => $role,
            ])->assertRedirect(route('issues.index'));

            $user = User::where('email', "user{$i}@campus.test")->firstOrFail();
            $this->assertTrue($user->hasRole($role));
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
    }

    public function test_admin_role_cannot_be_chosen_at_sign_up(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'X',
            'email' => 'x@campus.test',
            'password' => 'abcd',
            'password_confirmation' => 'abcd',
            'role' => 'admin',
        ])->assertRedirect('/register')->assertSessionHasErrors('role');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'x@campus.test']);
    }

    public function test_fixed_admin_can_log_in(): void
    {
        $this->seed(\Database\Seeders\AdminSeeder::class);

        $this->post('/login', ['email' => 'admin@gmail.com', 'password' => '1234'])
            ->assertRedirect(route('issues.index'));
        $this->assertTrue(auth()->user()->isAdmin());
    }

    public function test_unknown_role_is_rejected(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'X',
            'email' => 'x@campus.test',
            'password' => 'abcd',
            'password_confirmation' => 'abcd',
            'role' => 'superuser',
        ])->assertRedirect('/register')->assertSessionHasErrors('role');

        $this->assertGuest();
    }

    public function test_duplicate_email_and_mismatched_password_are_rejected(): void
    {
        User::factory()->create(['email' => 'taken@campus.test']);

        $this->from('/register')->post('/register', [
            'name' => 'X',
            'email' => 'taken@campus.test',
            'password' => 'secret123',
            'password_confirmation' => 'different',
        ])->assertRedirect('/register')->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }
}
