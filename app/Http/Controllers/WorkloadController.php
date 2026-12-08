<?php

namespace App\Http\Controllers;

use App\Services\WorkloadService;
use Illuminate\View\View;

/** Feature 8: the admin's workload page. Admin-only access is set in routes/workload.php. */
class WorkloadController extends Controller
{
    public function index(WorkloadService $workload): View
    {
        return view('workload.index', ['staff' => $workload->staffWithLoad()]);
    }
}

/**the controller: gets the data, hands it to the view */