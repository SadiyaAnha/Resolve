<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\IssueBoardController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\IssueDraftController;
use App\Http\Controllers\IssueFeedbackController;
use App\Http\Controllers\IssueVoteController;
use App\Http\Controllers\IssueStatusController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ResolutionReportController;
use App\Http\Controllers\StaffAssignmentController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/issues')->name('home');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/locations/children', [\App\Http\Controllers\LocationController::class, 'children'])->name('locations.children');

    // Priority board: every role sees all issues; students can upvote ("me too").
    Route::get('/all-issues', [IssueBoardController::class, 'index'])->name('issues.board');
    Route::post('/issues/{issue}/vote', [IssueVoteController::class, 'toggle'])
        ->middleware('role:student')
        ->name('issues.vote');

    // Satisfaction feedback on resolved issues: any student rates once; the reporter may also comment.
    Route::post('/issues/{issue}/feedback', [IssueFeedbackController::class, 'store'])
        ->middleware(['role:student', 'throttle:20,1'])
        ->name('issues.feedback.store');

    // Discussion thread under each issue. Everyone can read; students and the assigned staff can post.
    Route::get('/issues/{issue}/discussion', [DiscussionController::class, 'show'])->name('issues.discussion');
    Route::post('/issues/{issue}/comments', [DiscussionController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('issues.comments.store');
    Route::post('/comments/{comment}/like', [DiscussionController::class, 'like'])->name('comments.like');
    Route::delete('/comments/{comment}', [DiscussionController::class, 'destroy'])->name('comments.destroy');

    // Feature 1: reporting. The create route must stay above /issues/{issue}.
    Route::get('/issues', [IssueController::class, 'index'])->name('issues.index');
    Route::middleware('role:student')->group(function () {
        Route::get('/issues/create', [IssueController::class, 'create'])->name('issues.create');
        Route::post('/issues', [IssueController::class, 'store'])->name('issues.store');

        // Unfinished reports, listed beside the report form.
        Route::post('/drafts', [IssueDraftController::class, 'store'])->name('issues.drafts.store');
        Route::delete('/drafts/{draft}', [IssueDraftController::class, 'destroy'])
            ->whereNumber('draft')
            ->name('issues.drafts.destroy');
    });
    Route::get('/issues/{issue}', [IssueController::class, 'show'])->name('issues.show');

    // Features 5 and 6: assignment and status tracking.
    Route::post('/issues/{issue}/assignment', [StaffAssignmentController::class, 'store'])
        ->middleware('role:admin')
        ->name('issues.assignment.store');
    Route::patch('/issues/{issue}/status', [IssueStatusController::class, 'update'])
        ->middleware('role:staff,admin')
        ->name('issues.status.update');

    // Proof of work: staff submit it (In Progress -> Verification), admin verifies it (-> Resolved).
    Route::post('/issues/{issue}/report', [ResolutionReportController::class, 'store'])
        ->middleware('role:staff')
        ->name('issues.report.store');
    Route::post('/issues/{issue}/verify', [ResolutionReportController::class, 'verify'])
        ->middleware('role:admin')
        ->name('issues.verify');
    Route::post('/issues/{issue}/report/reject', [ResolutionReportController::class, 'reject'])
        ->middleware('role:admin')
        ->name('issues.report.reject');
    Route::get('/issues/{issue}/evidence', [ResolutionReportController::class, 'evidence'])
        ->name('issues.evidence');

    // Admins can delete resolved issues only.
    Route::delete('/issues/{issue}', [IssueController::class, 'destroy'])
        ->middleware('role:admin')
        ->name('issues.destroy');

    // Feature 16: in-app notifications.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/open', [NotificationController::class, 'open'])
        ->whereNumber('notification')
        ->name('notifications.open');
});

// Feature 8: workload distribution. It has its own route file.
Route::middleware('auth')->group(base_path('routes/Workload.php')); // Done by Pranto for Feature 8

// Feature 12: reopen and review. It has its own route file.
Route::middleware('auth')->group(base_path('routes/reopen.php'));

// Feature D3: campus announcements. It has its own route file.
Route::middleware('auth')->group(base_path('routes/announcements.php'));

// Feature 3: admin approval and "same issue". Each has its own route file.
Route::middleware('auth')->group(base_path('routes/approvals.php'));
Route::middleware('auth')->group(base_path('routes/similar.php'));

// Feature 17: report moderation. It has its own route file.
Route::middleware('auth')->group(base_path('routes/moderation.php'));

// User profile. It has its own route file.
Route::middleware('auth')->group(base_path('routes/profile.php'));

// Feature 22: direct contact. It has its own route file.
Route::middleware('auth')->group(base_path('routes/messages.php'));