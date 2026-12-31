<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\VhAssignment;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function __invoke(Request $request)
    {
        $worker = $request->user();

        $vehicles = VhAssignment::with(['vehicle', 'project'])
            ->where('company_id', $worker->company_id)
            ->where('driver_id', $worker->id)
            ->latest()
            ->get();

        return view('user.vehicles', compact('worker', 'vehicles'));
    }
}