<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\GroupStatusService;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // login form
    public function login()
    {
        return view('auth.login');
    }

    /**
     * The post-login landing page: the property dashboard, read-only, for every logged-in user.
     * It opens on property costs only; ?scope=all adds personal expenses such as school fees.
     */
    public function index(Request $request, DashboardService $dashboard, GroupStatusService $groupStatus): Renderable
    {
        $year = (int) $request->query('year', now('Africa/Dar_es_Salaam')->year);
        $propertyOnly = $request->query('scope') !== 'all';

        return view('dashboard', [
            'year' => $year,
            'years' => $dashboard->availableYears(),
            'propertyOnly' => $propertyOnly,
            'status' => $groupStatus->build($year, $propertyOnly),
            'overdueHouses' => $dashboard->overdueHouses(),
            'rentDueNext' => $dashboard->rentDueNext(),
        ]);
    }

    /**
     * "More" tab on phones: every page that does not have its own tab.
     */
    public function more(): Renderable
    {
        return view('more');
    }
}
