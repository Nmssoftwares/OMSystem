<?php

namespace App\Http\Controllers\Am;

use App\Http\Controllers\Controller;
use App\Models\AmAsset;
use App\Models\AmAssetAssignment;
use App\Models\AmAssetLog;

class DashboardController extends Controller
{
    public function index()
    {
        $companyId = auth()->user()->company_id;

        $assetStats = AmAsset::where('company_id', $companyId)
            ->selectRaw('
                COUNT(*) as total_asset_types,
                COALESCE(SUM(total_qty), 0) as total_units,
                COALESCE(SUM(available_qty), 0) as available_units,
                SUM(CASE WHEN condition_status = ? THEN 1 ELSE 0 END) as repair_count
            ', [AmAsset::CONDITION_REPAIR])
            ->first();

        $totalAssetTypes = (int) ($assetStats->total_asset_types ?? 0);
        $totalUnits = (int) ($assetStats->total_units ?? 0);
        $availableUnits = (int) ($assetStats->available_units ?? 0);
        $repairCount = (int) ($assetStats->repair_count ?? 0);

        $activeAssignments = AmAssetAssignment::where('company_id', $companyId)
            ->whereIn('status', [AmAssetAssignment::STATUS_ISSUED, AmAssetAssignment::STATUS_PARTIAL])
            ->get(['issued_qty', 'returned_qty', 'damaged_qty', 'lost_qty']);

        $issuedInHandUnits = $activeAssignments->sum(function ($row) {
            $accounted = (int) $row->returned_qty + (int) $row->damaged_qty + (int) $row->lost_qty;
            return max(0, (int) $row->issued_qty - $accounted);
        });

        $activeHoldersCount = AmAssetAssignment::where('company_id', $companyId)
            ->whereIn('status', [AmAssetAssignment::STATUS_ISSUED, AmAssetAssignment::STATUS_PARTIAL])
            ->distinct('user_id')
            ->count('user_id');

        $recentAssignments = AmAssetAssignment::with([
            'asset:id,asset_name,asset_code,category',
            'user:id,first_name,last_name,employee_code,designation,role',
            'project:id,project_name',
        ])
            ->where('company_id', $companyId)
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $recentLogs = AmAssetLog::with([
            'asset:id,asset_name,asset_code',
            'user:id,first_name,last_name',
            'project:id,project_name',
        ])
            ->where('company_id', $companyId)
            ->latest()
            ->limit(8)
            ->get();

        return view('am.dashboard', [
            'title'               => 'AM - Asset Management Dashboard',
            'totalAssetTypes'     => $totalAssetTypes,
            'totalUnits'          => $totalUnits,
            'availableUnits'      => $availableUnits,
            'issuedInHandUnits'   => $issuedInHandUnits,
            'activeHoldersCount'  => $activeHoldersCount,
            'repairCount'         => $repairCount,
            'recentAssignments'   => $recentAssignments,
            'recentLogs'          => $recentLogs,
            'statusMeta'          => AmAssetAssignment::STATUS_META,
        ]);
    }
}
