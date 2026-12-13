<?php

use App\Http\Controllers\IssueApprovalController;
use Illuminate\Support\Facades\Route;

// Feature 3: approval queue and decisions. Loaded from routes/web.php inside the "auth" group.
Route::middleware('role:admin')->group(function () {
    Route::get('/approvals', [IssueApprovalController::class, 'index'])->name('approvals.index');
    Route::post('/issues/{issue}/approve', [IssueApprovalController::class, 'approve'])->name('issues.approve');
    Route::post('/issues/{issue}/reject', [IssueApprovalController::class, 'reject'])->name('issues.reject');
});