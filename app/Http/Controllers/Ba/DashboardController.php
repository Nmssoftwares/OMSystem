<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $data['title'] = 'BA - Bank Accounts Dashboard';
        return view('ba.dashboard', $data);
    }
}
