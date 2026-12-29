<?php

use App\Http\Controllers\DirectMessageController;
use Illuminate\Support\Facades\Route;

// Feature 22: direct contact. Loaded from routes/web.php inside the "auth" group.
Route::middleware('role:student,staff')->prefix('messages')->group(function () {
    Route::get('/', [DirectMessageController::class, 'index'])->name('messages.index');
    Route::get('/{user}', [DirectMessageController::class, 'show'])->whereNumber('user')->name('messages.show');
    Route::post('/{user}', [DirectMessageController::class, 'store'])
        ->whereNumber('user')
        ->middleware('throttle:30,1')
        ->name('messages.store');
});
