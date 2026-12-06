<?php

namespace App\Http\Controllers\Am;

use App\Http\Controllers\Controller;
use App\Models\AmAsset;
use App\Models\AmAssetAssignment;
use App\Models\AmAssetLog;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class AssetAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $data['title'] = 'AM - Issue, Return & Transfer';
        $data['assets'] = AmAsset::where('company_id', $companyId)
            ->where('status', 1)
            ->orderBy('asset_name')
            ->get();

        $data['workers'] = User::where('company_id', $companyId)
            ->whereIn('role', [2, 3])
            ->where('status', 1)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $data['projects'] = Project::where('company_id', $companyId)
            ->orderBy('project_name')
            ->get();

        $data['statusMeta'] = AmAssetAssignment::STATUS_META;

        return view('am.view_assignments', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $userFilter = $request->input('user_id');
        $projectFilter = $request->input('project_id');
        $statusFilter = $request->input('status');

        $query = AmAssetAssignment::with([
            'asset:id,asset_name,asset_code,category',
            'user:id,first_name,last_name,employee_code,designation',
            'project:id,project_name',
        ])
            ->where('company_id', $companyId)
            ->when(!empty($userFilter), function ($q) use ($userFilter) {
                $q->where('user_id', (int) $userFilter);
            })
            ->when(!empty($projectFilter), function ($q) use ($projectFilter) {
                if ($projectFilter === 'none') {
                    $q->whereNull('project_id');
                } else {
                    $q->where('project_id', (int) $projectFilter);
                }
            })
            ->when(!empty($statusFilter), function ($q) use ($statusFilter) {
                $q->where('status', $statusFilter);
            });

        $statusMeta = AmAssetAssignment::STATUS_META;

        return DataTables::of($query->orderByDesc('issue_date')->orderByDesc('id'))
            ->addIndexColumn()
            ->addColumn('asset_col', function ($row) {
                $code = $row->asset && $row->asset->asset_code
                    ? '<span class="badge bg-light text-dark border me-1">' . e($row->asset->asset_code) . '</span>'
                    : '';
                return '<div class="fw-bold text-dark">' . $code . e($row->asset->asset_name ?? 'N/A') . '</div>';
            })
            ->addColumn('holder_col', function ($row) {
                $name = $row->user ? trim(($row->user->first_name ?? '') . ' ' . ($row->user->last_name ?? '')) : 'N/A';
                $code = $row->user && $row->user->employee_code
                    ? '<span class="badge bg-light text-dark border me-1">' . e($row->user->employee_code) . '</span>'
                    : '';
                $desig = $row->user && $row->user->designation
                    ? '<small class="text-muted d-block">' . e($row->user->designation) . '</small>'
                    : '';
                return '<div class="fw-semibold text-dark">' . $code . e($name) . '</div>' . $desig;
            })
            ->addColumn('project_col', function ($row) {
                return $row->project
                    ? '<span class="badge bg-secondary-subtle text-dark border">' . e($row->project->project_name) . '</span>'
                    : '<span class="text-muted">General</span>';
            })
            ->addColumn('qty_col', function ($row) {
                $pending = $row->pending_qty;
                $extra = [];
                if ((int) $row->returned_qty > 0) {
                    $extra[] = 'Ret: ' . (int) $row->returned_qty;
                }
                if ((int) $row->damaged_qty > 0) {
                    $extra[] = 'Dmg: ' . (int) $row->damaged_qty;
                }
                if ((int) $row->lost_qty > 0) {
                    $extra[] = 'Lost: ' . (int) $row->lost_qty;
                }

                $pendingHtml = $pending > 0
                    ? '<div class="text-primary fw-bold">In Hand: ' . $pending . '</div>'
                    : '<div class="text-muted small">Settled</div>';

                $subHtml = count($extra)
                    ? '<div class="small text-muted">' . e(implode(' | ', $extra)) . '</div>'
                    : '';

                return '<div><span class="fw-bold text-dark">Issued: ' . (int) $row->issued_qty . '</span>' . $pendingHtml . $subHtml . '</div>';
            })
            ->addColumn('dates_col', function ($row) {
                $issued = $row->issue_date ? $row->issue_date->format('d-M-Y') : '-';
                $due = $row->expected_return_date
                    ? '<small class="text-muted d-block">Due: ' . $row->expected_return_date->format('d-M-Y') . '</small>'
                    : '';
                return '<div>' . e($issued) . '</div>' . $due;
            })
            ->addColumn('status_badge', function ($row) use ($statusMeta) {
                $meta = $statusMeta[$row->status] ?? ['label' => ucfirst((string) $row->status), 'badge' => 'primary'];
                return '<span class="badge bg-' . e($meta['badge']) . '">' . e($meta['label']) . '</span>';
            })
            ->addColumn('action', function ($row) {
                $pending = $row->pending_qty;
                $holderName = $row->user ? trim(($row->user->first_name ?? '') . ' ' . ($row->user->last_name ?? '')) : 'Worker';
                $assetName = $row->asset->asset_name ?? 'Asset';

                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';

                if ($pending > 0) {
                    $html .= '<button type="button" class="btn btn-sm btn-outline-success rounded-circle returnAssetBtn" '
                        . 'data-id="' . $row->id . '" '
                        . 'data-asset="' . e($assetName) . '" '
                        . 'data-holder="' . e($holderName) . '" '
                        . 'data-pending="' . $pending . '" '
                        . 'title="Return / Damage / Lost Settlement" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-box-arrow-in-left fs-6"></i></button>';

                    $html .= '<button type="button" class="btn btn-sm btn-outline-info rounded-circle transferAssetBtn" '
                        . 'data-id="' . $row->id . '" '
                        . 'data-asset="' . e($assetName) . '" '
                        . 'data-holder="' . e($holderName) . '" '
                        . 'data-pending="' . $pending . '" '
                        . 'data-user_id="' . $row->user_id . '" '
                        . 'data-project_id="' . ($row->project_id ?? '') . '" '
                        . 'title="Transfer to Worker / Site" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-arrow-left-right fs-6"></i></button>';
                }

                $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteAssignmentBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'title="Delete Assignment" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-trash fs-6"></i></button>';

                $html .= '</div>';
                return $html;
            })
            ->rawColumns(['asset_col', 'holder_col', 'project_col', 'qty_col', 'dates_col', 'status_badge', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'asset_id'             => [
                'required',
                'integer',
                Rule::exists('am_assets', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'user_id'              => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'project_id'           => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'issued_qty'           => 'required|integer|min:1|max:100000',
            'issue_date'           => 'required|date',
            'expected_return_date' => 'nullable|date|after_or_equal:issue_date',
            'remarks'              => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $asset = AmAsset::where('company_id', $companyId)
                ->where('status', 1)
                ->lockForUpdate()
                ->findOrFail((int) $validated['asset_id']);

            $qty = (int) $validated['issued_qty'];
            if ($qty > (int) $asset->available_qty) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "Insufficient available stock for {$asset->asset_name}. Available: " . (int) $asset->available_qty,
                ], 422);
            }

            $asset->update([
                'available_qty' => (int) $asset->available_qty - $qty,
            ]);

            $projectId = !empty($validated['project_id']) ? (int) $validated['project_id'] : null;

            $assignment = AmAssetAssignment::create([
                'company_id'           => $companyId,
                'asset_id'             => $asset->id,
                'user_id'              => (int) $validated['user_id'],
                'project_id'           => $projectId,
                'issued_qty'           => $qty,
                'returned_qty'         => 0,
                'damaged_qty'          => 0,
                'lost_qty'             => 0,
                'issue_date'           => $validated['issue_date'],
                'expected_return_date' => $validated['expected_return_date'] ?? null,
                'closed_date'          => null,
                'status'               => AmAssetAssignment::STATUS_ISSUED,
                'remarks'              => $validated['remarks'] ?? null,
                'issued_by'            => auth()->id(),
            ]);

            AmAssetLog::create([
                'company_id'     => $companyId,
                'asset_id'       => $asset->id,
                'assignment_id'  => $assignment->id,
                'user_id'        => (int) $validated['user_id'],
                'project_id'     => $projectId,
                'action_type'    => AmAssetLog::ACTION_ISSUE,
                'qty'            => $qty,
                'condition_note' => $validated['remarks'] ?? 'Issued to worker/site',
                'performed_by'   => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Asset issued successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to issue asset: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function processReturn(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'return_qty'  => 'required|integer|min:0|max:100000',
            'damaged_qty' => 'required|integer|min:0|max:100000',
            'lost_qty'    => 'required|integer|min:0|max:100000',
            'action_date' => 'required|date',
            'remarks'     => 'nullable|string|max:1000',
        ]);

        $retQty = (int) $validated['return_qty'];
        $dmgQty = (int) $validated['damaged_qty'];
        $lostQty = (int) $validated['lost_qty'];
        $totalActionQty = $retQty + $dmgQty + $lostQty;

        if ($totalActionQty < 1) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Enter at least 1 unit across Returned, Damaged, or Lost.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $assignment = AmAssetAssignment::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            $pendingQty = $assignment->pending_qty;
            if ($totalActionQty > $pendingQty) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "Total quantity ({$totalActionQty}) exceeds pending in-hand units ({$pendingQty}).",
                ], 422);
            }

            $asset = AmAsset::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($assignment->asset_id);

            // Healthy returned units go back to available stock; damaged/lost units stay out of available stock
            $newAvailable = (int) $asset->available_qty + $retQty;
            $newTotal = (int) $asset->total_qty;
            $newCondition = $asset->condition_status;

            if ($dmgQty > 0) {
                $newCondition = AmAsset::CONDITION_REPAIR;
            }
            if ($lostQty > 0) {
                $newTotal = max(0, $newTotal - $lostQty);
            }

            $asset->update([
                'total_qty'        => $newTotal,
                'available_qty'    => $newAvailable,
                'condition_status' => $newCondition,
            ]);

            $newReturnedTotal = (int) $assignment->returned_qty + $retQty;
            $newDamagedTotal = (int) $assignment->damaged_qty + $dmgQty;
            $newLostTotal = (int) $assignment->lost_qty + $lostQty;
            $accountedTotal = $newReturnedTotal + $newDamagedTotal + $newLostTotal;

            $newStatus = AmAssetAssignment::STATUS_PARTIAL;
            $closedDate = null;
            if ($accountedTotal >= (int) $assignment->issued_qty) {
                $closedDate = $validated['action_date'];
                if ($newDamagedTotal > 0 || $newLostTotal > 0) {
                    $newStatus = $newReturnedTotal === 0
                        ? AmAssetAssignment::STATUS_DAMAGED_LOST
                        : AmAssetAssignment::STATUS_RETURNED;
                } else {
                    $newStatus = AmAssetAssignment::STATUS_RETURNED;
                }
            }

            $mergedRemarks = $assignment->remarks;
            if (!empty($validated['remarks'])) {
                $mergedRemarks = $mergedRemarks
                    ? trim($mergedRemarks) . ' | ' . trim($validated['remarks'])
                    : trim($validated['remarks']);
            }

            $assignment->update([
                'returned_qty' => $newReturnedTotal,
                'damaged_qty'  => $newDamagedTotal,
                'lost_qty'     => $newLostTotal,
                'closed_date'  => $closedDate,
                'status'       => $newStatus,
                'remarks'      => $mergedRemarks,
            ]);

            if ($retQty > 0) {
                AmAssetLog::create([
                    'company_id'     => $companyId,
                    'asset_id'       => $asset->id,
                    'assignment_id'  => $assignment->id,
                    'user_id'        => $assignment->user_id,
                    'project_id'     => $assignment->project_id,
                    'action_type'    => AmAssetLog::ACTION_RETURN,
                    'qty'            => $retQty,
                    'condition_note' => $validated['remarks'] ?? 'Returned in working condition',
                    'performed_by'   => auth()->id(),
                ]);
            }

            if ($dmgQty > 0) {
                AmAssetLog::create([
                    'company_id'     => $companyId,
                    'asset_id'       => $asset->id,
                    'assignment_id'  => $assignment->id,
                    'user_id'        => $assignment->user_id,
                    'project_id'     => $assignment->project_id,
                    'action_type'    => AmAssetLog::ACTION_DAMAGE,
                    'qty'            => $dmgQty,
                    'condition_note' => $validated['remarks'] ?? 'Marked damaged on return',
                    'performed_by'   => auth()->id(),
                ]);
            }

            if ($lostQty > 0) {
                AmAssetLog::create([
                    'company_id'     => $companyId,
                    'asset_id'       => $asset->id,
                    'assignment_id'  => $assignment->id,
                    'user_id'        => $assignment->user_id,
                    'project_id'     => $assignment->project_id,
                    'action_type'    => AmAssetLog::ACTION_LOSS,
                    'qty'            => $lostQty,
                    'condition_note' => $validated['remarks'] ?? 'Marked missing/lost',
                    'performed_by'   => auth()->id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Asset return/settlement recorded successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to process return: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function transfer(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'transfer_qty'  => 'required|integer|min:1|max:100000',
            'to_user_id'    => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'to_project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'transfer_date' => 'required|date',
            'remarks'       => 'nullable|string|max:1000',
        ]);

        $transferQty = (int) $validated['transfer_qty'];
        $toUserId = (int) $validated['to_user_id'];
        $toProjectId = !empty($validated['to_project_id']) ? (int) $validated['to_project_id'] : null;

        DB::beginTransaction();
        try {
            $oldAssignment = AmAssetAssignment::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            $pendingQty = $oldAssignment->pending_qty;
            if ($transferQty > $pendingQty) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "Transfer quantity ({$transferQty}) exceeds pending in-hand units ({$pendingQty}).",
                ], 422);
            }

            if ($toUserId === (int) $oldAssignment->user_id && $toProjectId === ($oldAssignment->project_id ? (int) $oldAssignment->project_id : null)) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Select a different worker or site for transfer.',
                ], 422);
            }

            // Reduce issued_qty on old assignment by transferred units and update status
            $newOldIssuedQty = max(0, (int) $oldAssignment->issued_qty - $transferQty);
            $oldAccounted = (int) $oldAssignment->returned_qty + (int) $oldAssignment->damaged_qty + (int) $oldAssignment->lost_qty;
            $oldRemaining = max(0, $newOldIssuedQty - $oldAccounted);

            $oldStatus = $oldAssignment->status;
            $oldClosedDate = $oldAssignment->closed_date;
            if ($oldRemaining === 0 && $newOldIssuedQty > 0) {
                $oldStatus = AmAssetAssignment::STATUS_RETURNED;
                $oldClosedDate = $validated['transfer_date'];
            } elseif ($newOldIssuedQty === 0) {
                $oldAssignment->delete();
                $oldAssignment = null;
            }

            if ($oldAssignment) {
                $oldAssignment->update([
                    'issued_qty'  => $newOldIssuedQty,
                    'status'      => $oldStatus,
                    'closed_date' => $oldClosedDate,
                ]);
            }

            $newAssignment = AmAssetAssignment::create([
                'company_id'           => $companyId,
                'asset_id'             => $id ? AmAssetAssignment::where('company_id', $companyId)->withTrashed()->find($id)?->asset_id ?? $oldAssignment?->asset_id : null,
                'user_id'              => $toUserId,
                'project_id'           => $toProjectId,
                'issued_qty'           => $transferQty,
                'returned_qty'         => 0,
                'damaged_qty'          => 0,
                'lost_qty'             => 0,
                'issue_date'           => $validated['transfer_date'],
                'expected_return_date' => null,
                'closed_date'          => null,
                'status'               => AmAssetAssignment::STATUS_ISSUED,
                'remarks'              => $validated['remarks'] ?? 'Transferred asset',
                'issued_by'            => auth()->id(),
            ]);

            AmAssetLog::create([
                'company_id'     => $companyId,
                'asset_id'       => $newAssignment->asset_id,
                'assignment_id'  => $newAssignment->id,
                'user_id'        => $toUserId,
                'project_id'     => $toProjectId,
                'action_type'    => AmAssetLog::ACTION_TRANSFER,
                'qty'            => $transferQty,
                'condition_note' => $validated['remarks'] ?? 'Transferred to worker/site',
                'performed_by'   => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Asset transferred successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to transfer asset: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        DB::beginTransaction();
        try {
            $assignment = AmAssetAssignment::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            $pendingQty = $assignment->pending_qty;
            if ($pendingQty > 0) {
                $asset = AmAsset::where('company_id', $companyId)
                    ->lockForUpdate()
                    ->find($assignment->asset_id);

                if ($asset) {
                    $asset->update([
                        'available_qty' => (int) $asset->available_qty + $pendingQty,
                    ]);
                }
            }

            $assignment->delete();
            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Assignment deleted and available stock restored.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete assignment: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $assignments = AmAssetAssignment::with([
            'asset:id,asset_name,asset_code',
            'user:id,first_name,last_name,employee_code',
            'project:id,project_name',
        ])
            ->where('company_id', $companyId)
            ->orderByDesc('issue_date')
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('am.pdf.assignments_list', [
            'assignments'  => $assignments,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ])->setPaper('a4', 'landscape');

        return $pdf->download('AM_Assignments_' . date('Ymd_His') . '.pdf');
    }
}
