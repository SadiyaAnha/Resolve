<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ProfileStatsService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(User $user, ProfileStatsService $profiles): View
    {
        $seesAll = Gate::allows('viewPrivateStats', $user);

        return view('profile.show', [
            'person' => $user,
            'stats' => $profiles->statsFor($user, $seesAll),
        ]);
    }
}