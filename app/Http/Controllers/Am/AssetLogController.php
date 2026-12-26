<?php

namespace App\Http\Controllers\Am;

use App\Http\Controllers\Controller;
use App\Models\AmAssetLog;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class AssetLogController extends Controller
{
    public function index(Request $request)
    {
        return view('am.logs', [
            'title' => 'AM - Asset Audit Logs',
            'actionLabels' => AmAssetLog::ACTION_LABELS,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $actionFilter = $request->input('action_type');

        $query = AmAssetLog::with([
            'asset:id,asset_name,asset_code,serial_number',
            'user:id,first_name,last_name,employee_code',
            'project:id,project_name',
            'performer:id,first_name,last_name',
        ])
            ->where('company_id', $companyId)
            ->when(! empty($actionFilter), function ($q) use ($actionFilter) {
                $q->where('action_type', $actionFilter);
            });

        return DataTables::of($query->latest('id'))
            ->addIndexColumn()
            ->addColumn('asset_col', function ($row) {
                if (! $row->asset) {
                    return '<span class="text-muted">Asset no longer available</span>';
                }

                $code = $row->asset->asset_code
                    ? '<span class="badge bg-light text-dark border me-1">' . e($row->asset->asset_code) . '</span>'
                    : '';
                $serial = $row->asset->serial_number
                    ? ' <small class="text-muted">(' . e($row->asset->serial_number) . ')</small>'
                    : '';

                return '<a class="fw-semibold" href="' . e(route('am.assets.history.index', $row->asset_id)) . '">' . $code . e($row->asset->asset_name) . '</a>' . $serial;
            })
            ->addColumn('action_badge', function ($row) {
                $badge = match ($row->action_type) {
                    AmAssetLog::ACTION_STOCK_IN => 'success',
                    AmAssetLog::ACTION_ISSUE => 'primary',
                    AmAssetLog::ACTION_RETURN => 'info text-dark',
                    AmAssetLog::ACTION_NEEDS_REPAIR, AmAssetLog::ACTION_REPAIR_SENT => 'warning text-dark',
                    AmAssetLog::ACTION_REPAIR_COMPLETED => 'success',
                    AmAssetLog::ACTION_DAMAGE => 'warning text-dark',
                    AmAssetLog::ACTION_LOSS, AmAssetLog::ACTION_SCRAP => 'danger',
                    AmAssetLog::ACTION_TRANSFER => 'secondary',
                    default => 'dark',
                };

                return '<span class="badge bg-' . e($badge) . '">' . e(AmAssetLog::ACTION_LABELS[$row->action_type] ?? $row->action_type) . '</span>';
            })
            ->addColumn('qty_col', function ($row) {
                return '<span class="fw-bold text-dark">' . (int) $row->qty . '</span>';
            })
            ->addColumn('holder_col', function ($row) {
                if (! $row->user) {
                    return '<span class="text-muted">-</span>';
                }

                return e(trim(($row->user->first_name ?? '') . ' ' . ($row->user->last_name ?? '')));
            })
            ->addColumn('project_col', function ($row) {
                return $row->project ? e($row->project->project_name) : '<span class="text-muted">-</span>';
            })
            ->addColumn('performed_by_col', function ($row) {
                return $row->performer
                    ? e(trim(($row->performer->first_name ?? '') . ' ' . ($row->performer->last_name ?? '')))
                    : 'System';
            })
            ->addColumn('date_col', function ($row) {
                return $row->occurred_on?->format('d-M-Y') ?? $row->created_at?->format('d-M-Y h:i A') ?? '-';
            })
            ->rawColumns(['asset_col', 'action_badge', 'qty_col', 'holder_col', 'project_col'])
            ->make(true);
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $logs = AmAssetLog::with([
            'asset:id,asset_name,asset_code,serial_number',
            'user:id,first_name,last_name',
            'project:id,project_name',
            'performer:id,first_name,last_name',
        ])
            ->where('company_id', $companyId)
            ->when($request->filled('asset_id'), fn($query) => $query->where('asset_id', $request->integer('asset_id')))
            ->when($request->filled('action_type'), fn($query) => $query->where('action_type', $request->string('action_type')->toString()))
            ->latest('id')
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('am.pdf.logs', [
            'logs' => $logs,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ])->setPaper('a4', 'landscape');

        return $pdf->download('AM_Logs_' . date('Ymd_His') . '.pdf');
    }
}
