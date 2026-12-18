<?php

namespace App\Http\Controllers\Am;

use App\Http\Controllers\Controller;
use App\Models\AmAsset;
use App\Models\AmAssetLog;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class AssetHistoryController extends Controller
{
    public function index(Request $request, int $id): View
    {
        $companyId = (int) $request->user()->company_id;
        $asset = AmAsset::withTrashed()->where('company_id', $companyId)->findOrFail($id);

        return view('am.asset-history', [
            'title' => 'AM - Asset History',
            'asset' => $asset,
            'actionLabels' => AmAssetLog::ACTION_LABELS,
        ]);
    }

    public function datatable(Request $request, int $id): JsonResponse
    {
        $companyId = (int) $request->user()->company_id;
        $asset = AmAsset::withTrashed()->where('company_id', $companyId)->findOrFail($id);
        $actionFilter = $request->input('action_type');

        $query = AmAssetLog::with([
            'user:id,first_name,last_name,employee_code',
            'project:id,project_name',
            'performer:id,first_name,last_name',
            'transaction:id,type,invoice_number,vendor_name,unit_cost',
        ])
            ->where('company_id', $companyId)
            ->where('asset_id', $asset->id)
            ->when(! empty($actionFilter), function ($q) use ($actionFilter) {
                $q->where('action_type', $actionFilter);
            });

        $actionLabels = AmAssetLog::ACTION_LABELS;

        return DataTables::of($query->orderByDesc('occurred_on')->orderByDesc('id'))
            ->addIndexColumn()
            ->addColumn('date_col', function ($row) {
                $date = $row->occurred_on ?? $row->created_at;

                return $date ? e($date->format('d-M-Y')) : '-';
            })
            ->addColumn('action_badge', function ($row) use ($actionLabels) {
                $label = $actionLabels[$row->action_type] ?? ucfirst((string) $row->action_type);

                $badge = match ($row->action_type) {
                    AmAssetLog::ACTION_STOCK_IN, AmAssetLog::ACTION_RETURN, AmAssetLog::ACTION_REPAIR_COMPLETED => 'success',
                    AmAssetLog::ACTION_ISSUE, AmAssetLog::ACTION_TRANSFER => 'primary',
                    AmAssetLog::ACTION_NEEDS_REPAIR, AmAssetLog::ACTION_REPAIR_SENT => 'warning text-dark',
                    AmAssetLog::ACTION_DAMAGE, AmAssetLog::ACTION_LOSS => 'danger',
                    default => 'secondary',
                };

                return '<span class="badge bg-' . $badge . '">' . e($label) . '</span>';
            })
            ->addColumn('qty_col', function ($row) {
                return '<span class="fw-bold text-dark">' . (int) $row->qty . '</span>';
            })
            ->addColumn('holder_site_col', function ($row) {
                $worker = $row->user
                    ? trim(($row->user->first_name ?? '') . ' ' . ($row->user->last_name ?? ''))
                    : '';
                $site = $row->project ? $row->project->project_name : '';
                $vendor = $row->transaction?->vendor_name ?? '';

                if ($worker === '' && $site === '' && $vendor === '') {
                    return '<span class="text-muted">-</span>';
                }

                $html = '';
                if ($worker !== '') {
                    $html .= '<div class="fw-semibold text-dark">' . e($worker) . '</div>';
                }
                if ($site !== '') {
                    $html .= '<small class="text-muted d-block">' . e($site) . '</small>';
                }
                if ($vendor !== '') {
                    $html .= '<small class="text-info-emphasis d-block">Vendor: ' . e($vendor) . '</small>';
                }

                return $html;
            })
            ->addColumn('performer_col', function ($row) {
                $name = $row->performer
                    ? trim(($row->performer->first_name ?? '') . ' ' . ($row->performer->last_name ?? ''))
                    : '';

                return $name !== '' ? e($name) : '<span class="text-muted">-</span>';
            })
            ->addColumn('notes_col', function ($row) {
                $note = $row->condition_note ? e($row->condition_note) : '<span class="text-muted">-</span>';
                $invoice = $row->transaction?->invoice_number ?? '';

                if ($invoice !== '') {
                    $note .= '<small class="text-muted d-block">Bill: ' . e($invoice) . '</small>';
                }

                return $note;
            })
            ->filterColumn('holder_site_col', function ($query, $keyword) {
                $like = '%' . $keyword . '%';
                $query->where(function ($q) use ($like) {
                    $q->whereHas('user', function ($uq) use ($like) {
                        $uq->where('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('employee_code', 'like', $like);
                    })
                        ->orWhereHas('project', function ($pq) use ($like) {
                            $pq->where('project_name', 'like', $like);
                        })
                        ->orWhereHas('transaction', function ($tq) use ($like) {
                            $tq->where('vendor_name', 'like', $like)
                                ->orWhere('invoice_number', 'like', $like);
                        });
                });
            })
            ->rawColumns(['action_badge', 'qty_col', 'holder_site_col', 'performer_col', 'notes_col'])
            ->make(true);
    }

    public function exportPdf(Request $request, int $id)
    {
        $companyId = (int) $request->user()->company_id;
        $asset = AmAsset::withTrashed()->where('company_id', $companyId)->findOrFail($id);
        $actionFilter = $request->input('action_type');

        $logs = AmAssetLog::with([
            'asset:id,asset_name,asset_code,serial_number',
            'user:id,first_name,last_name,employee_code',
            'project:id,project_name',
            'performer:id,first_name,last_name',
            'transaction:id,type,invoice_number,vendor_name,unit_cost',
        ])
            ->where('company_id', $companyId)
            ->where('asset_id', $asset->id)
            ->when(! empty($actionFilter), function ($q) use ($actionFilter) {
                $q->where('action_type', $actionFilter);
            })
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('am.pdf.logs', [
            'logs' => $logs,
            'asset' => $asset,
            'actionLabels' => AmAssetLog::ACTION_LABELS,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ])->setPaper('a4', 'landscape');

        $fileCode = $asset->asset_code ? preg_replace('/[^A-Za-z0-9_-]/', '_', $asset->asset_code) : $asset->id;

        return $pdf->download('AM_Asset_History_' . $fileCode . '_' . date('Ymd_His') . '.pdf');
    }
}
