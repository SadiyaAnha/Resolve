<?php

use App\Http\Controllers\ContentReportController;
use App\Http\Controllers\DirectDeleteController;
use App\Http\Controllers\ModerationController;
use Illuminate\Support\Facades\Route;

// Feature 17: report moderation. Loaded from routes/web.php inside the "auth" group.

// Students and staff press the red Report button.
Route::middleware(['role:student,staff', 'throttle:20,1'])->group(function () {
    Route::post('/issues/{issue}/flag', [ContentReportController::class, 'storeForIssue'])->name('issues.flag.store');
    Route::post('/comments/{comment}/flag', [ContentReportController::class, 'storeForComment'])->name('comments.flag.store');
});

// Admins review the reports.
Route::middleware('role:admin')->prefix('moderation')->group(function () {
    Route::redirect('/', '/moderation/reports')->name('moderation.index');
    Route::get('/reports', [ModerationController::class, 'reports'])->name('moderation.reports.index');
    Route::get('/reports/{report}', [ModerationController::class, 'show'])->whereNumber('report')->name('moderation.reports.show');
    Route::post('/reports/{report}/hide', [ModerationController::class, 'hide'])->whereNumber('report')->name('moderation.reports.hide');
    Route::post('/reports/{report}/ignore', [ModerationController::class, 'ignore'])->whereNumber('report')->name('moderation.reports.ignore');
});
Route::middleware('role:admin')->prefix('moderation')->group(function () {
    Route::get('/hidden', [ModerationController::class, 'hidden'])->name('moderation.hidden.index');
    Route::get('/hidden/posts/{issue}', [ModerationController::class, 'hiddenPost'])->whereNumber('issue')->name('moderation.hidden.posts.show');
    Route::delete('/hidden/posts/{issue}', [ModerationController::class, 'deletePost'])->whereNumber('issue')->name('moderation.hidden.posts.delete');
    Route::get('/hidden/comments/{comment}', [ModerationController::class, 'hiddenComment'])->whereNumber('comment')->name('moderation.hidden.comments.show');
    Route::delete('/hidden/comments/{comment}', [ModerationController::class, 'deleteComment'])->whereNumber('comment')->name('moderation.hidden.comments.delete');
});

// Feature 19: admins delete a post or comment directly, with a reason.
Route::middleware('role:admin')->prefix('moderation')->group(function () {
    Route::delete('/posts/{issue}', [DirectDeleteController::class, 'post'])->whereNumber('issue')->name('moderation.posts.destroy');
    Route::delete('/comments/{comment}', [DirectDeleteController::class, 'comment'])->whereNumber('comment')->name('moderation.comments.destroy');
});
