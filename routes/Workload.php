/**feature's own route file */


<?php

use App\Http\Controllers\WorkloadController;
use Illuminate\Support\Facades\Route;

// Feature 8. Loaded from routes/web.php inside the "auth" group.
Route::get('/workload', [WorkloadController::class, 'index'])
    ->middleware('role:admin')
    ->name('workload.index');