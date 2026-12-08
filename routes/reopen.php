<?php

use App\Http\Controllers\ReopenRequestController;
use Illuminate\Support\Facades\Route;

// Feature 12. Loaded from routes/web.php inside the "auth" group.
Route::post('/issues/{issue}/reopen', [ReopenRequestController::class, 'store'])
    ->middleware(['role:student', 'throttle:10,1'])
    ->name('issues.reopen.store');

Route::middleware('role:admin')->group(function () {
    Route::post('/reopen-requests/{reopenRequest}/approve', [ReopenRequestController::class, 'approve'])
        ->name('reopen-requests.approve');
    Route::post('/reopen-requests/{reopenRequest}/reject', [ReopenRequestController::class, 'reject'])
        ->name('reopen-requests.reject');
});