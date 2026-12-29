<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// User profile. Loaded from routes/web.php inside the "auth" group.
Route::get('/profile/{user}', [ProfileController::class, 'show'])->name('profile.show');