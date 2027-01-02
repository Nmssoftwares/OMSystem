<?php

namespace App\Http\Controllers\API\User\Vh;

use App\Http\Controllers\API\User\MobileController;
use App\Models\VhAssignment;
use Illuminate\Http\Request;

class VehicleController extends MobileController
{
    public function __invoke(Request $request)
    {
        $worker = $request->user();

        $vehicles = VhAssignment::with(['vehicle', 'project'])
            ->where('company_id', $worker->company_id)
            ->where('driver_id', $worker->id)
            ->latest()
            ->get();

        return [
            'count' => $vehicles->count(),
            'records' => $vehicles->map(fn ($item) => [
                'id' => $item->id,
                'vehicle_number' => $item->vehicle->vehicle_number ?? '-',
                'vehicle_type' => $item->vehicle->vehicle_type ?? $item->vehicle->type ?? '',
                'project_name' => $item->project->project_name ?? $item->project->name ?? '-',
                'assigned_from' => $item->assigned_from ? $item->assigned_from->format('d M Y') : '-',
                'assigned_to' => $item->assigned_to ? $item->assigned_to->format('d M Y') : 'Ongoing',
                'start_meter' => $item->start_meter ?? '-',
                'end_meter' => $item->end_meter ?? '-',
                'status' => $item->status ?? '-',
            ])->values(),
        ];
    }
}