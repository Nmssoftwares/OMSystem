<?php

namespace App\Http\Controllers\Cb;

use App\Http\Controllers\Controller;
use App\Models\CbLetterpad;

class DashboardController extends Controller
{
    public function index()
    {
        $counts = CbLetterpad::where('company_id', auth()->user()->company_id)
            ->selectRaw('status, COUNT(*) as quantity')->groupBy('status')->pluck('quantity', 'status');

        return view('cb.dashboard', [
            'title' => 'CB - Dashboard',
            'metrics' => ['Total' => $counts->sum(), 'Active' => $counts[1] ?? 0, 'Inactive' => $counts[0] ?? 0],
        ]);
    }
}
