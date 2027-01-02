<?php

namespace App\Http\Controllers\API\User\Am;

use App\Http\Controllers\API\User\MobileController;
use App\Models\AmAssetAssignment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AssetController extends MobileController
{
    public function __invoke(Request $request)
    {
        $worker = $request->user();

        $assets = AmAssetAssignment::with('asset')
            ->where('company_id', $worker->company_id)
            ->where('user_id', $worker->id)
            ->latest()
            ->get();

        return [
            'count' => $assets->count(),
            'records' => $assets->map(function ($item) {
                $asset = $item->asset ?? $item;
                $assignedDate = $item->assigned_date ?? $item->issued_date ?? $item->created_at;

                return [
                    'id' => $item->id,
                    'name' => $asset->name ?? $asset->asset_name ?? '-',
                    'code' => $asset->asset_code ?? $asset->code ?? $asset->serial_number ?? '-',
                    'assigned_date' => $assignedDate ? Carbon::parse($assignedDate)->format('d M Y') : '-',
                    'quantity' => $item->quantity ?? 1,
                    'status' => $item->status ?? 'Assigned',
                ];
            })->values(),
        ];
    }
}