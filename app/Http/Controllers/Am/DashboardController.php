<?php

namespace App\Http\Controllers\Am;

use App\Http\Controllers\Controller;
use App\Models\AmAsset;
use App\Models\AmAssetAssignment;
use App\Models\AmAssetLog;
use App\Models\AmAssetTransaction;
use App\Models\AmVendor;

class DashboardController extends Controller
{
    public function index()
    {
        $companyId = auth()->user()->company_id;

        $assetStats = AmAsset::where('company_id', $companyId)
            ->selectRaw('
                COUNT(*) as total_asset_types,
                COALESCE(SUM(total_qty), 0) as total_units,
                COALESCE(SUM(CASE WHEN status = 1 THEN available_qty ELSE 0 END), 0) as available_units,
                COALESCE(SUM(in_repair_qty), 0) as repair_count,
                COALESCE(SUM(needs_repair_qty + damaged_qty), 0) as attention_count
            ')
            ->first();

        $totalAssetTypes = (int) ($assetStats->total_asset_types ?? 0);
        $totalUnits = (int) ($assetStats->total_units ?? 0);
        $availableUnits = (int) ($assetStats->available_units ?? 0);
        $repairCount = (int) ($assetStats->repair_count ?? 0);
        $attentionCount = (int) ($assetStats->attention_count ?? 0);

        $activeAssignments = AmAssetAssignment::where('company_id', $companyId)
            ->whereIn('status', [AmAssetAssignment::STATUS_ISSUED, AmAssetAssignment::STATUS_PARTIAL])
            ->get(['issued_qty', 'returned_qty', 'damaged_qty', 'lost_qty', 'transferred_qty']);

        $issuedInHandUnits = $activeAssignments->sum(function ($row) {
            return $row->pending_qty;
        });

        $activeHoldersCount = AmAssetAssignment::where('company_id', $companyId)
            ->whereIn('status', [AmAssetAssignment::STATUS_ISSUED, AmAssetAssignment::STATUS_PARTIAL])
            ->distinct('user_id')
            ->count('user_id');

        $grossPurchaseSpend = (float) AmAssetTransaction::where('company_id', $companyId)
            ->where('type', AmAssetTransaction::TYPE_PURCHASE)
            ->selectRaw('COALESCE(SUM(quantity * COALESCE(unit_cost, 0)), 0) as total_spend')
            ->value('total_spend');

        $purchaseReturnSpend = (float) AmAssetTransaction::where('company_id', $companyId)
            ->where('type', AmAssetTransaction::TYPE_PURCHASE_RETURN)
            ->selectRaw('COALESCE(SUM(quantity * COALESCE(unit_cost, 0)), 0) as total_return')
            ->value('total_return');

        $totalPurchaseSpend = max(0, round($grossPurchaseSpend - $purchaseReturnSpend, 2));

        $totalRepairSpend = (float) AmAssetTransaction::where('company_id', $companyId)
            ->where('type', AmAssetTransaction::TYPE_REPAIR)
            ->whereNotNull('closed_on')
            ->sum('repair_cost');

        $vendors = AmVendor::forCompany($companyId)
            ->with([
                'transactions' => fn($q) => $q->select('id', 'vendor_id', 'type', 'quantity', 'unit_cost', 'repair_cost', 'closed_on'),
                'payments' => fn($q) => $q->select('id', 'vendor_id', 'amount'),
            ])
            ->get();

        $totalVendorDue = round($vendors->sum(function (AmVendor $vendor) {
            $purchaseTotal = (float) $vendor->transactions
                ->where('type', AmAssetTransaction::TYPE_PURCHASE)
                ->sum(fn($tx) => (float) $tx->quantity * (float) ($tx->unit_cost ?? 0));

            $purchaseReturnTotal = (float) $vendor->transactions
                ->where('type', AmAssetTransaction::TYPE_PURCHASE_RETURN)
                ->sum(fn($tx) => (float) $tx->quantity * (float) ($tx->unit_cost ?? 0));

            $repairTotal = (float) $vendor->transactions
                ->where('type', AmAssetTransaction::TYPE_REPAIR)
                ->whereNotNull('closed_on')
                ->sum(fn($tx) => (float) ($tx->repair_cost ?? 0));

            $paidTotal = (float) $vendor->payments->sum(fn($p) => (float) $p->amount);

            $billed = max(0, ($purchaseTotal - $purchaseReturnTotal) + $repairTotal);

            return max(0, $billed - $paidTotal);
        }), 2);

        $recentAssignments = AmAssetAssignment::with([
            'asset:id,asset_name,asset_code,category,serial_number',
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
            'title' => 'AM - Asset Management Dashboard',
            'totalAssetTypes' => $totalAssetTypes,
            'totalUnits' => $totalUnits,
            'availableUnits' => $availableUnits,
            'issuedInHandUnits' => $issuedInHandUnits,
            'activeHoldersCount' => $activeHoldersCount,
            'repairCount' => $repairCount,
            'attentionCount' => $attentionCount,
            'scrappedCount' => (int) AmAsset::withTrashed()->where('company_id', $companyId)->sum('scrapped_qty'),
            'totalPurchaseSpend' => $totalPurchaseSpend,
            'totalRepairSpend' => $totalRepairSpend,
            'totalVendorDue' => $totalVendorDue,
            'recentAssignments' => $recentAssignments,
            'recentLogs' => $recentLogs,
            'statusMeta' => AmAssetAssignment::STATUS_META,
        ]);
    }
}
