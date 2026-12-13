<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Issue;
use App\Models\User;
use App\Services\AnnouncementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Carbon;

/** Feature D3: Campus Announcements. */
class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    /** What a datetime-local input submits: wall-clock time, minute precision, no offset. */
    private function inputTime($time): string
    {
        return $time->copy()->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i');
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Library closed',
            'body' => 'The library is closed for cleaning.',
            'starts_at' => $this->inputTime(now()),
            'ends_at' => $this->inputTime(now()->addDay()),
            'location_scope' => '',
            'department_scope' => '',
        ], $overrides);
    }

    private function page(User $user): string
    {
        return $this->actingAs($user)->get(route('announcements.index'))->assertOk()->getContent();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    // ---- Access control ----

    public function test_every_signed_in_role_can_open_the_announcements_page(): void
    {
        foreach (['admin', 'staff', 'student'] as $role) {
            $this->actingAs(User::factory()->$role()->create())->get(route('announcements.index'))->assertOk();
        }
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $announcement = Announcement::factory()->create();

        $this->get(route('announcements.index'))->assertRedirect(route('login'));
        $this->post(route('announcements.store'), $this->validData())->assertRedirect(route('login'));
        $this->delete(route('announcements.destroy', $announcement))->assertRedirect(route('login'));
    }

    public function test_only_admins_can_create_announcements(): void
    {
        foreach (['staff', 'student'] as $role) {
            $this->actingAs(User::factory()->$role()->create())
                ->post(route('announcements.store'), $this->validData())->assertForbidden();
        }
        $this->assertSame(0, Announcement::count());

        $admin = $this->admin();
        $this->actingAs($admin)->post(route('announcements.store'), $this->validData())
            ->assertRedirect(route('announcements.index'));

        $announcement = Announcement::firstOrFail();
        $this->assertSame('Library closed', $announcement->title);
        $this->assertSame($admin->id, $announcement->created_by);
    }

    public function test_only_admins_can_delete_announcements(): void
    {
        $announcement = Announcement::factory()->create();

        foreach (['staff', 'student'] as $role) {
            $this->actingAs(User::factory()->$role()->create())
                ->delete(route('announcements.destroy', $announcement))->assertForbidden();
        }
        $this->assertModelExists($announcement);

        $this->actingAs($this->admin())
            ->delete(route('announcements.destroy', $announcement))->assertRedirect(route('announcements.index'));
        $this->assertModelMissing($announcement);
    }

    // ---- Validation ----

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs($this->admin())
            ->post(route('announcements.store'), [])
            ->assertSessionHasErrors(['title', 'body', 'starts_at', 'ends_at']);

        $this->assertSame(0, Announcement::count());
    }

    public function test_the_end_date_cannot_be_before_the_start_date(): void
    {
        $this->actingAs($this->admin())
            ->post(route('announcements.store'), $this->validData([
                'starts_at' => '2026-12-10T10:00',
                'ends_at' => '2026-12-10T09:59',
            ]))
            ->assertSessionHasErrors('ends_at');

        $this->assertSame(0, Announcement::count());
    }

    public function test_the_end_date_may_equal_the_start_date(): void
    {
        $this->actingAs($this->admin())
            ->post(route('announcements.store'), $this->validData([
                'starts_at' => '2026-12-10T10:00',
                'ends_at' => '2026-12-10T10:00',
            ]))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame(1, Announcement::count());
    }

    public function test_empty_scopes_are_stored_as_null_and_scopes_are_kept(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('announcements.store'), $this->validData());
        $this->actingAs($admin)->post(route('announcements.store'), $this->validData([
            'title' => 'IT notice', 'location_scope' => ' Building 4 ', 'department_scope' => 'IT',
        ]));

        $campusWide = Announcement::where('title', 'Library closed')->firstOrFail();
        $this->assertNull($campusWide->location_scope);
        $this->assertNull($campusWide->department_scope);

        $scoped = Announcement::where('title', 'IT notice')->firstOrFail();
        $this->assertSame('Building 4', $scoped->location_scope);
        $this->assertSame('IT', $scoped->department_scope);
    }

    // ---- Timezone and status ----

    public function test_the_app_timezone_is_asia_dhaka_by_default(): void
    {
        $this->assertSame('Asia/Dhaka', config('app.timezone'));
        $this->assertSame('Asia/Dhaka', now()->getTimezone()->getName());
    }

    public function test_an_announcement_posted_for_the_current_minute_is_active_straight_away(): void
    {
        // Seconds are not 0, but the form only sends the minute: 01:50 must still be <= 01:50:37.
                $this->travelTo(Carbon::parse('2026-12-09 01:50:37', config('app.timezone')));

        $this->actingAs($this->admin())->post(route('announcements.store'), $this->validData([
            'title' => 'Posted right now',
            'starts_at' => '2026-12-09T01:50',
            'ends_at' => '2026-12-09T05:00',
        ]))->assertSessionDoesntHaveErrors();

        $announcement = Announcement::firstOrFail();
        $this->assertSame(Announcement::STATUS_ACTIVE, $announcement->status());
        $this->assertSame('2026-12-09 01:50:00', $announcement->starts_at->format('Y-m-d H:i:s'));

        foreach (['student', 'staff'] as $role) {
            $this->assertStringContainsString('Posted right now', $this->page(User::factory()->$role()->create()));
        }
    }

    public function test_a_wall_clock_time_is_not_shifted_by_hours(): void
    {
        $this->travelTo(now()->setTime(12, 0, 0));
        $this->actingAs($this->admin())->post(route('announcements.store'), $this->validData([
            'starts_at' => $this->inputTime(now()),
            'ends_at' => $this->inputTime(now()->addHours(2)),
        ]));

        $announcement = Announcement::firstOrFail();

        $this->assertSame('12:00', $announcement->starts_at->format('H:i'));
        $this->assertSame('14:00', $announcement->ends_at->format('H:i'));
        $this->assertSame(Announcement::STATUS_ACTIVE, $announcement->status());
    }

    public function test_a_future_announcement_goes_scheduled_then_active_then_expired_by_itself(): void
    {
        $this->travelTo(now()->setTime(10, 0, 0));
        $student = User::factory()->student()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($this->admin())->post(route('announcements.store'), $this->validData([
            'title' => 'Timed notice',
            'starts_at' => $this->inputTime(now()->addHours(2)),
            'ends_at' => $this->inputTime(now()->addHours(4)),
        ]));

        $announcement = Announcement::firstOrFail();

        // Before the start: Scheduled, hidden from students and staff.
        $this->assertSame(Announcement::STATUS_SCHEDULED, $announcement->status());
        foreach ([$student, $staff] as $user) {
            $this->assertStringNotContainsString('Timed notice', $this->page($user));
        }

        // Past the start: Active and visible, with no update to the row.
        $this->travelTo(now()->setTime(12, 30, 0));
        $this->assertSame(Announcement::STATUS_ACTIVE, $announcement->fresh()->status());
        foreach ([$student, $staff] as $user) {
            $this->assertStringContainsString('Timed notice', $this->page($user));
        }

        // Past the end: Expired and hidden again.
        $this->travelTo(now()->setTime(14, 30, 0));
        $this->assertSame(Announcement::STATUS_EXPIRED, $announcement->fresh()->status());
        foreach ([$student, $staff] as $user) {
            $this->assertStringNotContainsString('Timed notice', $this->page($user));
        }

        // The admin still sees it, marked Expired.
        $this->actingAs($this->admin())->get(route('announcements.index'))->assertSee('Timed notice')->assertSee('Expired');
    }

    public function test_status_is_computed_and_not_a_database_column(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('announcements', 'status'));

        $this->assertSame(Announcement::STATUS_ACTIVE, Announcement::factory()->make()->status());
        $this->assertSame(Announcement::STATUS_SCHEDULED, Announcement::factory()->upcoming()->make()->status());
        $this->assertSame(Announcement::STATUS_EXPIRED, Announcement::factory()->expired()->make()->status());
    }

    public function test_the_window_boundaries_are_inclusive(): void
    {
        $this->freezeTime();
        Announcement::factory()->create(['title' => 'Starts now', 'starts_at' => now(), 'ends_at' => now()->addHour()]);
        Announcement::factory()->create(['title' => 'Ends now', 'starts_at' => now()->subHour(), 'ends_at' => now()]);

        $this->assertEqualsCanonicalizing(['Starts now', 'Ends now'], Announcement::active()->pluck('title')->all());
    }

    // ---- The announcements page: non-admins ----

    public function test_non_admins_see_active_notices_only_and_no_admin_controls(): void
    {
        Announcement::factory()->create(['title' => 'Active notice']);
        Announcement::factory()->expired()->create(['title' => 'Expired notice']);
        Announcement::factory()->upcoming()->create(['title' => 'Future notice']);

        foreach (['student', 'staff'] as $role) {
            $this->actingAs(User::factory()->$role()->create())
                ->get(route('announcements.index'))
                ->assertOk()
                ->assertSee('Active notice')
                ->assertDontSee('Expired notice')
                ->assertDontSee('Future notice')
                ->assertDontSee('Post announcement')
                ->assertDontSee('name="title"', false)
                ->assertDontSee('Delete')
                ->assertDontSee('Scheduled');
        }
    }

    public function test_non_admins_see_an_empty_state_when_nothing_is_active(): void
    {
        Announcement::factory()->expired()->create();

        $this->actingAs(User::factory()->student()->create())
            ->get(route('announcements.index'))
            ->assertSee('There are no active announcements right now.');
    }

    public function test_non_admins_see_the_published_time_but_never_the_end_time(): void
    {
        Announcement::factory()->create([
            'title' => 'Timed notice',
            'starts_at' => '2026-12-09 01:50:00',
            'ends_at' => '2099-03-04 17:25:00',
        ]);
        $this->travelTo('2026-12-09 03:00:00');

        foreach (['student', 'staff'] as $role) {
            $this->actingAs(User::factory()->$role()->create())
                ->get(route('announcements.index'))
                ->assertSee('Published: Dec 9, 2026 1:50 AM')
                ->assertDontSee('Mar 4, 2099')
                ->assertDontSee('5:25 PM')
                ->assertDontSee('Until');
        }
    }

    // ---- The announcements page: admins ----

    public function test_admins_see_all_statuses_with_both_times_and_controls(): void
    {
        $active = Announcement::factory()->create([
            'title' => 'Active notice',
            'starts_at' => '2026-12-09 01:50:00',
            'ends_at' => '2099-03-04 17:25:00',
        ]);
        Announcement::factory()->expired()->create(['title' => 'Expired notice']);
        Announcement::factory()->upcoming()->create(['title' => 'Future notice']);
        $this->travelTo('2026-12-09 03:00:00');

        $this->actingAs($this->admin())
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Active notice')
            ->assertSee('Expired notice')
            ->assertSee('Future notice')
            ->assertSee('Dec 9, 2026 1:50 AM')
            ->assertSee('Mar 4, 2099 5:25 PM')
            ->assertSee('Post announcement')
            ->assertSee(route('announcements.destroy', $active), false)
            ->assertSee('Scheduled')
            ->assertSee('Active')
            ->assertSee('Expired');
    }

    public function test_the_announcements_link_is_in_the_nav_for_every_role(): void
    {
        foreach (['student', 'staff', 'admin'] as $role) {
            $this->actingAs(User::factory()->$role()->create())
                ->get(route('issues.board'))
                ->assertSee(route('announcements.index'), false);
        }
    }

    // ---- Announcements appear only on /announcements ----

    public function test_announcements_are_not_shown_on_other_pages(): void
    {
        Announcement::factory()->create(['title' => 'Active notice', 'body' => 'Unique banner body text']);
        Announcement::factory()->upcoming()->create(['title' => 'Future notice']);

        $student = User::factory()->student()->create();
        Issue::factory()->create(['student_id' => $student->id]);

        $pages = [
            [$student, [route('issues.board'), route('issues.index'), route('issues.create'), route('notifications.index')]],
            [User::factory()->staff()->create(), [route('issues.board'), route('issues.index')]],
            [$this->admin(), [route('issues.board'), route('issues.index'), route('workload.index'), route('notifications.index')]],
        ];

        foreach ($pages as [$user, $urls]) {
            foreach ($urls as $url) {
                $this->actingAs($user)->get($url)->assertOk()
                    ->assertDontSee('Active notice')
                    ->assertDontSee('Unique banner body text')
                    ->assertDontSee('Future notice')
                    ->assertDontSee('Campus announcements');
            }
        }

        $this->actingAs($student)->get(route('announcements.index'))->assertSee('Unique banner body text');
    }

    // ---- Scope filtering (service) ----

    public function test_the_service_filters_by_location_and_department_scope(): void
    {
        Announcement::factory()->create(['title' => 'Campus notice']);
        Announcement::factory()->create(['title' => 'Building 4 notice', 'location_scope' => 'Building 4']);
        Announcement::factory()->create(['title' => 'IT notice', 'department_scope' => 'IT']);
        Announcement::factory()->expired()->create(['title' => 'Expired notice']);

        $service = app(AnnouncementService::class);
        $student = User::factory()->student()->create();
        Issue::factory()->create(['student_id' => $student->id, 'location_details' => 'building 4, Room 301']);

        $this->assertSame(['Campus notice'], $service->activeFor(null)->pluck('title')->all());
        $this->assertEqualsCanonicalizing(
            ['Campus notice', 'Building 4 notice'],
            $service->activeFor($student)->pluck('title')->all()
        );
        $this->assertEqualsCanonicalizing(
            ['Campus notice', 'IT notice'],
            $service->activeFor(null, null, 'it')->pluck('title')->all()
        );
    }
}
