<?php

use App\Http\Controllers\AnnouncementController;
use Illuminate\Support\Facades\Route;

// Feature D3. Loaded from routes/web.php inside the "auth" group.
// Every signed-in role can read the active notices; only admins can post or delete.
Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');

Route::middleware('role:admin')->group(function () {
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
        ->name('announcements.destroy');
});
