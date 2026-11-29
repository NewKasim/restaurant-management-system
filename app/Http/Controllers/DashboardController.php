<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected DashboardService $dashboard) {}

    /** Full dashboard page. Blocks are filtered by the user's permissions. */
    public function index(Request $request): View
    {
        return view('dashboard', ['data' => $this->dashboard->build($request->user())]);
    }

    /** Live blocks only, polled by the page for auto refresh. */
    public function live(Request $request): View
    {
        return view('dashboard._live', ['data' => $this->dashboard->build($request->user())]);
    }
}
