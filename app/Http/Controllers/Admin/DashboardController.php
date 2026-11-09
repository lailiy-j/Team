<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    /**
     * Show admin dashboard.
     */
    public function index()
    {
        // TODO: kirim $statistik, $grafik, dll. dari database (sekarang masih dummy di view)
        return view('pages.admin.dashboard');
    }
}
