<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnnouncementRequest;
use App\Models\Announcement;
use App\Services\AnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Feature D3: campus announcements. Everyone reads; store and destroy are admin-only in routes/announcements.php. */
class AnnouncementController extends Controller
{
    public function index(Request $request, AnnouncementService $announcements): View
    {
        // Admins monitor everything (active, scheduled, expired); everyone else sees active notices only.
        $list = $request->user()->isAdmin()
            ? $announcements->all()
            : Announcement::active()->latest('starts_at')->get();

        return view('announcements.index', ['announcements' => $list]);
    }

    public function store(StoreAnnouncementRequest $request, AnnouncementService $announcements): RedirectResponse
    {
        $data = $request->validated();

        // An empty scope field means campus-wide, so store null rather than "".
        $data['location_scope'] = filled($data['location_scope'] ?? null) ? trim($data['location_scope']) : null;
        $data['department_scope'] = filled($data['department_scope'] ?? null) ? trim($data['department_scope']) : null;

        $announcements->create($data, $request->user());

        return redirect()->route('announcements.index')->with('success', 'Announcement posted.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()->route('announcements.index')->with('success', 'Announcement deleted.');
    }
}
