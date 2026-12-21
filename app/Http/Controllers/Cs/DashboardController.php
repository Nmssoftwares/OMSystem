<?php

namespace App\Http\Controllers\Cs;

use App\Http\Controllers\Controller;
use App\Models\CsCategory;
use App\Models\CsUnit;

class DashboardController extends Controller
{
    public function index()
    {
        $summary = [];
        foreach (['categories' => CsCategory::class, 'units' => CsUnit::class] as $key => $model) {
            $counts = $model::where('company_id', auth()->user()->company_id)
                ->selectRaw('status, COUNT(*) as quantity')->groupBy('status')->pluck('quantity', 'status');

            $summary[$key] = [
                'Total' => $counts->sum(),
                'Active' => $counts[1] ?? 0,
                'Inactive' => $counts[0] ?? 0,
            ];
        }

        return view('cs.dashboard', ['title' => 'CS - Dashboard', 'summary' => $summary]);
    }
}
