<?php

namespace App\Http\Controllers\Am;

use App\Http\Controllers\Controller;
use App\Models\AmAsset;
use App\Models\AmAssetAssignment;
use App\Models\AmAssetLog;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $data['title'] = 'AM - Assets & Machines Master';
        $data['conditionLabels'] = AmAsset::CONDITION_LABELS;
        return view('am.view_assets', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $conditionFilter = $request->input('condition_status');
        $statusFilter = $request->input('status');

        $query = AmAsset::where('company_id', $companyId)
            ->when(!empty($conditionFilter), function ($q) use ($conditionFilter) {
                $q->where('condition_status', $conditionFilter);
            })
            ->when($statusFilter !== null && $statusFilter !== '', function ($q) use ($statusFilter) {
                $q->where('status', (int)$statusFilter);
            });

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('asset_info', function ($row) {
                $codeBadge = $row->asset_code
                    ? '<span class="badge bg-light text-dark border me-1">' . e($row->asset_code) . '</span>'
                    : '';
                $cat = $row->category
                    ? '<small class="text-muted d-block">' . e($row->category) . '</small>'
                    : '';
                return '<div class="fw-bold text-dark">' . $codeBadge . e($row->asset_name) . '</div>' . $cat;
            })
            ->addColumn('stock_col', function ($row) {
                $total = (int)$row->total_qty;
                $avail = (int)$row->available_qty;
                $inHand = max(0, $total - $avail);
                return '<div class="small">'
                    . '<span class="fw-bold text-dark">Total: ' . $total . '</span> | '
                    . '<span class="fw-bold text-success">Avail: ' . $avail . '</span>'
                    . '<div class="text-muted">Issued/Out: ' . $inHand . '</div>'
                    . '</div>';
            })
            ->addColumn('cost_col', function ($row) {
                return $row->purchase_cost !== null
                    ? '<span class="fw-semibold text-dark">&#8377;' . number_format((float) $row->purchase_cost, 2) . '</span>'
                    : '<span class="text-muted">-</span>';
            })
            ->addColumn('condition_badge', function ($row) {
                $cond = $row->condition_status ?? AmAsset::CONDITION_ACTIVE;
                $label = AmAsset::CONDITION_LABELS[$cond] ?? ucfirst($cond);
                $badge = match ($cond) {
                    AmAsset::CONDITION_ACTIVE  => 'success',
                    AmAsset::CONDITION_REPAIR  => 'warning text-dark',
                    AmAsset::CONDITION_RETIRED => 'secondary',
                    default                    => 'primary',
                };
                return '<span class="badge bg-' . e($badge) . '">' . e($label) . '</span>';
            })
            ->addColumn('status_badge', function ($row) {
                $checked = (int)$row->status === 1 ? 'checked' : '';
                return '<div class="form-check form-switch d-flex justify-content-center align-items-center mb-0">
                    <input class="form-check-input status-toggle" type="checkbox" data-id="' . $row->id . '" ' . $checked . ' style="cursor:pointer; width:38px; height:20px;">
                </div>';
            })
            ->addColumn('action', function ($row) {
                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<button type="button" class="btn btn-sm btn-outline-success rounded-circle addStockBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-name="' . e($row->asset_name) . '" '
                    . 'title="Add Stock Units" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-plus-circle fs-6"></i></button>';

                $html .= '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editAssetBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-asset_name="' . e($row->asset_name) . '" '
                    . 'data-asset_code="' . e($row->asset_code ?? '') . '" '
                    . 'data-category="' . e($row->category ?? '') . '" '
                    . 'data-total_qty="' . (int) $row->total_qty . '" '
                    . 'data-available_qty="' . (int) $row->available_qty . '" '
                    . 'data-purchase_cost="' . e($row->purchase_cost ?? '') . '" '
                    . 'data-condition_status="' . e($row->condition_status ?? AmAsset::CONDITION_ACTIVE) . '" '
                    . 'data-status="' . (int) $row->status . '" '
                    . 'data-notes="' . e($row->notes ?? '') . '" '
                    . 'title="Edit Asset" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-pencil fs-6"></i></button>';

                $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteAssetBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'title="Delete Asset" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-trash fs-6"></i></button>';

                $html .= '</div>';
                return $html;
            })
            ->rawColumns(['asset_info', 'stock_col', 'cost_col', 'condition_badge', 'status_badge', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'asset_name'       => 'required|string|max:150',
            'asset_code'       => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('am_assets', 'asset_code')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId)->whereNotNull('asset_code');
                }),
            ],
            'category'         => 'nullable|string|max:80',
            'total_qty'        => 'required|integer|min:0|max:100000',
            'purchase_cost'    => 'nullable|numeric|min:0|max:999999999.99',
            'condition_status' => ['required', Rule::in(array_keys(AmAsset::CONDITION_LABELS))],
            'status'           => 'required|in:0,1',
            'notes'            => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $qty = (int) $validated['total_qty'];
            $code = isset($validated['asset_code']) && trim($validated['asset_code']) !== ''
                ? strtoupper(trim($validated['asset_code']))
                : null;

            $asset = AmAsset::create([
                'company_id'       => $companyId,
                'asset_name'       => trim($validated['asset_name']),
                'asset_code'       => $code,
                'category'         => isset($validated['category']) && trim($validated['category']) !== '' ? trim($validated['category']) : null,
                'total_qty'        => $qty,
                'available_qty'    => $qty,
                'purchase_cost'    => $validated['purchase_cost'] ?? null,
                'condition_status' => $validated['condition_status'],
                'status'           => (int) $validated['status'],
                'notes'            => $validated['notes'] ?? null,
                'created_by'       => auth()->id(),
            ]);

            if ($qty > 0) {
                AmAssetLog::create([
                    'company_id'     => $companyId,
                    'asset_id'       => $asset->id,
                    'assignment_id'  => null,
                    'user_id'        => null,
                    'project_id'     => null,
                    'action_type'    => AmAssetLog::ACTION_STOCK_IN,
                    'qty'            => $qty,
                    'condition_note' => 'Initial stock added (' . $asset->asset_name . ')',
                    'performed_by'   => auth()->id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Asset added successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to add asset: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $asset = AmAsset::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'asset_name'       => 'required|string|max:150',
            'asset_code'       => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('am_assets', 'asset_code')
                    ->where(function ($query) use ($companyId) {
                        return $query->where('company_id', $companyId)->whereNotNull('asset_code');
                    })
                    ->ignore($asset->id),
            ],
            'category'         => 'nullable|string|max:80',
            'total_qty'        => 'required|integer|min:0|max:100000',
            'purchase_cost'    => 'nullable|numeric|min:0|max:999999999.99',
            'condition_status' => ['required', Rule::in(array_keys(AmAsset::CONDITION_LABELS))],
            'status'           => 'required|in:0,1',
            'notes'            => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $lockedAsset = AmAsset::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            $currentlyOut = max(0, (int) $lockedAsset->total_qty - (int)$lockedAsset->available_qty);
            $newTotalQty = (int)$validated['total_qty'];

            if ($newTotalQty < $currentlyOut) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "Total quantity cannot be less than {$currentlyOut} unit(s) currently issued/out.",
                ], 422);
            }

            $newAvailableQty = max(0, $newTotalQty - $currentlyOut);
            $code = isset($validated['asset_code']) && trim($validated['asset_code']) !== ''
                ? strtoupper(trim($validated['asset_code']))
                : null;

            $lockedAsset->update([
                'asset_name'       => trim($validated['asset_name']),
                'asset_code'       => $code,
                'category'         => isset($validated['category']) && trim($validated['category']) !== '' ? trim($validated['category']) : null,
                'total_qty'        => $newTotalQty,
                'available_qty'    => $newAvailableQty,
                'purchase_cost'    => $validated['purchase_cost'] ?? null,
                'condition_status' => $validated['condition_status'],
                'status'           => (int) $validated['status'],
                'notes'            => $validated['notes'] ?? null,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Asset updated successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update asset: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function addStock(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'add_qty' => 'required|integer|min:1|max:100000',
            'notes'   => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $asset = AmAsset::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            $addQty = (int) $validated['add_qty'];
            $asset->update([
                'total_qty'     => (int) $asset->total_qty + $addQty,
                'available_qty' => (int) $asset->available_qty + $addQty,
            ]);

            AmAssetLog::create([
                'company_id'     => $companyId,
                'asset_id'       => $asset->id,
                'assignment_id'  => null,
                'user_id'        => null,
                'project_id'     => null,
                'action_type'    => AmAssetLog::ACTION_STOCK_IN,
                'qty'            => $addQty,
                'condition_note' => $validated['notes'] ?? 'Additional stock added',
                'performed_by'   => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => "{$addQty} unit(s) added to stock.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to add stock: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function updateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'id'     => 'required|integer|exists:am_assets,id',
            'status' => 'required|in:0,1',
        ]);

        $companyId = auth()->user()->company_id;
        $asset = AmAsset::where('company_id', $companyId)->findOrFail($request->id);
        $asset->status = (int)$request->status;
        $asset->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Asset status updated successfully.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $asset = AmAsset::where('company_id', $companyId)->findOrFail($id);

        $hasActiveAssignment = AmAssetAssignment::where('company_id', $companyId)
            ->where('asset_id', $asset->id)
            ->whereIn('status', [AmAssetAssignment::STATUS_ISSUED, AmAssetAssignment::STATUS_PARTIAL])
            ->exists();

        if ($hasActiveAssignment) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot delete asset while units are currently issued to workers/sites.',
            ], 422);
        }

        try {
            $asset->delete();

            return response()->json([
                'status'  => 'success',
                'message' => 'Asset deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete asset: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $assets = AmAsset::where('company_id', $companyId)
            ->orderBy('asset_name')
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('am.pdf.assets_list', [
            'assets'       => $assets,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ]);

        return $pdf->download('AM_Assets_' . date('Ymd_His') . '.pdf');
    }
}
