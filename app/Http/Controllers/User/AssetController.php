<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AmAssetAssignment;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    public function __invoke(Request $request)
    {
        $worker = $request->user();

        $assets = AmAssetAssignment::with('asset')
            ->where('company_id', $worker->company_id)
            ->where('user_id', $worker->id)
            ->latest()
            ->get();

        return view('user.assets', compact('worker', 'assets'));
    }
}