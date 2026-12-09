<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Feature D3: creates announcements and works out which active ones a viewer should see. */
class AnnouncementService
{
    public function create(array $data, User $admin): Announcement
    {
        $announcement = new Announcement($data);
        $announcement->created_by = $admin->id;
        $announcement->save();

        return $announcement;
    }

    /** Every announcement for the admin page: newest start first. */
    public function all(): Collection
    {
        return Announcement::orderByDesc('starts_at')->orderByDesc('id')->get();
    }

    /**
     * The active announcements this viewer should see in the banner.
     *
     * - A null scope is campus-wide and is visible to everyone, guests included.
     * - A location scope matches when the viewer's context mentions that place: the explicit
     *   $location, or the location of any issue they can see (case-insensitive, partial match).
     * - A department scope matches the explicit $department (case-insensitive, exact).
     * - When both scopes are set, both must match.
     * - Admins manage the notices, so they see every active one.
     *
     * Expired and future announcements are filtered out in the database query.
     */
    public function activeFor(?User $user, ?string $location = null, ?string $department = null): Collection
    {
        $active = Announcement::active()->orderByDesc('starts_at')->orderByDesc('id')->get();

        if ($user?->isAdmin()) {
            return $active;
        }

        $locations = $this->locationContext($user, $location);
        $department = $this->normalise($department);

        return $active->filter(function (Announcement $announcement) use ($locations, $department) {
            return $this->locationMatches($announcement->location_scope, $locations)
                && $this->departmentMatches($announcement->department_scope, $department);
        })->values();
    }

    /** @return string[] lower-cased places the viewer is connected to */
    private function locationContext(?User $user, ?string $location): array
    {
        $places = [];

        if ($user !== null) {
            $places = Issue::visibleTo($user)->pluck('location_details')->all();
        }

        if ($location !== null) {
            $places[] = $location;
        }

        return collect($places)->map(fn ($place) => $this->normalise($place))->filter()->unique()->values()->all();
    }

    private function locationMatches(?string $scope, array $locations): bool
    {
        if ($scope === null) {
            return true;
        }

        $scope = $this->normalise($scope);

        return collect($locations)->contains(fn (string $place) => Str::contains($place, $scope));
    }

    private function departmentMatches(?string $scope, ?string $department): bool
    {
        return $scope === null || $this->normalise($scope) === $department;
    }

    private function normalise(?string $value): ?string
    {
        $value = Str::lower(trim((string) $value));

        return $value === '' ? null : $value;
    }
}
