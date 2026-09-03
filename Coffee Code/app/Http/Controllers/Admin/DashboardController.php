<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OnlineOrderAnalytics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, OnlineOrderAnalytics $analytics): View
    {
        return view('admin.dashboard', ['dashboard' => $analytics->dashboard($request)]);
    }
}
