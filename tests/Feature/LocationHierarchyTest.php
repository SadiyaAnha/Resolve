<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Campus;
use App\Models\Floor;
use App\Models\Issue;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationHierarchyTest extends TestCase
{
    use RefreshDatabase;

    private function path(): array
    {
        $campus = Campus::create(['name' => 'Campus A']);
        $building = Building::create(['campus_id' => $campus->id, 'name' => 'Building A']);
        $floor = Floor::create(['building_id' => $building->id, 'name' => 'Floor 1']);
        $room = Room::create(['floor_id' => $floor->id, 'name' => 'Room 101']);

        return [$campus, $building, $floor, $room];
    }

    public function test_location_endpoint_returns_direct_children_for_each_level(): void
    {
        [$campus, $building, $floor, $room] = $this->path();
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->getJson(route('locations.children', ['level' => 'buildings', 'parent_id' => $campus->id]))
            ->assertOk()
            ->assertExactJson([['id' => $building->id, 'name' => 'Building A']]);

        $this->actingAs($student)
            ->getJson(route('locations.children', ['level' => 'floors', 'parent_id' => $building->id]))
            ->assertOk()
            ->assertExactJson([['id' => $floor->id, 'name' => 'Floor 1']]);

        $this->actingAs($student)
            ->getJson(route('locations.children', ['level' => 'rooms', 'parent_id' => $floor->id]))
            ->assertOk()
            ->assertExactJson([['id' => $room->id, 'name' => 'Room 101']]);
    }

    public function test_location_endpoint_returns_empty_array_for_parent_without_children(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->getJson(route('locations.children', ['level' => 'buildings', 'parent_id' => 9999]))
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_location_endpoint_returns_clean_422_for_invalid_level_or_parent_id(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->getJson(route('locations.children', ['level' => 'campuses', 'parent_id' => 1]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('level');

        $this->actingAs($student)
            ->getJson(route('locations.children', ['level' => 'rooms', 'parent_id' => 'not-an-id']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_reporter_can_submit_a_valid_structured_location_and_breadcrumb_is_saved(): void
    {
        [$campus, $building, $floor, $room] = $this->path();
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post(route('issues.store'), [
            'title' => 'Projector broken',
            'description' => 'Projector does not turn on in the lecture room.',
            'campus_id' => $campus->id,
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'room_id' => $room->id,
            'category_text' => 'IT',
        ])->assertRedirect();

        $issue = Issue::firstOrFail();
        $this->assertSame($campus->id, $issue->campus_id);
        $this->assertSame('Campus A › Building A › Floor 1 › Room 101', $issue->location_details);
    }

    public function test_mismatched_hierarchy_is_rejected(): void
    {
        [$campus, , $floor, $room] = $this->path();
        $otherCampus = Campus::create(['name' => 'Campus B']);
        $otherBuilding = Building::create(['campus_id' => $otherCampus->id, 'name' => 'Other']);
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post(route('issues.store'), [
            'title' => 'Projector broken',
            'description' => 'Projector does not turn on in the lecture room.',
            'campus_id' => $campus->id,
            'building_id' => $otherBuilding->id,
            'floor_id' => $floor->id,
            'room_id' => $room->id,
        ])->assertSessionHasErrors('room_id');

        $this->assertDatabaseCount('issues', 0);
    }

    public function test_partial_location_path_shows_friendly_floor_and_room_errors(): void
    {
        [$campus, $building] = $this->path();
        $student = User::factory()->student()->create();

        $this->actingAs($student)->from(route('issues.create'))->post(route('issues.store'), [
            'title' => 'Projector broken',
            'description' => 'Projector does not turn on in the lecture room.',
            'campus_id' => $campus->id,
            'building_id' => $building->id,
            'location_details' => '',
        ])->assertSessionHasErrors(['floor_id', 'room_id']);

        $errors = session('errors');
        $floorMessage = implode(' ', $errors->get('floor_id'));
        $roomMessage = implode(' ', $errors->get('room_id'));

        $this->assertStringContainsString('floor', strtolower($floorMessage));
        $this->assertStringContainsString('room', strtolower($roomMessage));
        $this->assertStringNotContainsString('floor id', strtolower($floorMessage));
        $this->assertStringNotContainsString('room id', strtolower($roomMessage));
        $this->assertSame('Please select a floor.', $floorMessage);
        $this->assertSame('Please select a room.', $roomMessage);
        $this->assertDatabaseCount('issues', 0);
    }

    public function test_empty_location_fails_but_explicit_legacy_location_details_are_supported(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post(route('issues.store'), [
            'title' => 'Projector broken',
            'description' => 'Projector does not turn on in the lecture room.',
            'location_details' => '',
        ])->assertSessionHasErrors('location_details');

        $this->assertDatabaseCount('issues', 0);

        $this->actingAs($student)->post(route('issues.store'), [
            'title' => 'Projector broken',
            'description' => 'Projector does not turn on in the lecture room.',
            'location_details' => 'Room 101',
        ])->assertRedirect();

        $this->assertDatabaseHas('issues', ['location_details' => 'Room 101']);
    }

    public function test_create_form_has_named_placeholders_and_safe_cascading_script(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->withSession([
            '_old_input' => ['title' => 'Previously entered title'],
        ])->get(route('issues.create'))
            ->assertOk()
            ->assertSee('value="Previously entered title"', false)
            ->assertSee('Choose building')
            ->assertSee('Choose floor')
            ->assertSee('Choose room')
            ->assertDontSee('Selected campus location')
            ->assertDontSee('id !== child')
            ->assertDontSee("load('room_id')");
    }

    public function test_admin_can_filter_and_group_issues_by_location_level(): void
    {
        [$campus, $building, $floor, $room] = $this->path();
        $issue = Issue::factory()->create([
            'campus_id' => $campus->id,
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'room_id' => $room->id,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('issues.index', ['campus_id' => $campus->id, 'group_by' => 'building']))
            ->assertOk()
            ->assertSee($issue->title)
            ->assertSee('Building A');
    }
}
