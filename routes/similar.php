<?php

use App\Http\Controllers\SameIssueController;
use Illuminate\Support\Facades\Route;

// Feature 3: "same issue" button in the student's suggestions. Loaded from routes/web.php inside the "auth" group.
Route::post('/issues/{issue}/same-issue', [SameIssueController::class, 'store'])
    ->middleware(['role:student', 'throttle:30,1'])
    ->name('issues.same.store');