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
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class AssetAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $data['title'] = 'AM - Asset Assignments';
        $data['assets'] = AmAsset::where('company_id', $companyId)
            ->where('status', 1)
            ->where('available_qty', '>', 0)
            ->orderBy('asset_name')
            ->get();

        $data['workers'] = User::where('company_id', $companyId)
            ->whereIn('role', [User::ROLE_COMPANY_ADMIN, User::ROLE_USER])
            ->where('status', 1)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $data['projects'] = Project::where('company_id', $companyId)
            ->orderBy('project_name')
            ->get();

        $data['statusMeta'] = AmAssetAssignment::STATUS_META;

        return view('am.assignments', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $userFilter = $request->input('user_id');
        $projectFilter = $request->input('project_id');
        $statusFilter = $request->input('status');

        $query = AmAssetAssignment::with([
            'asset:id,asset_name,asset_code,category,serial_number',
            'user:id,first_name,last_name,employee_code,designation',
            'project:id,project_name',
        ])
            ->where('company_id', $companyId)
            ->when(! empty($userFilter), function ($q) use ($userFilter) {
                $q->where('user_id', (int) $userFilter);
            })
            ->when(! empty($projectFilter), function ($q) use ($projectFilter) {
                if ($projectFilter === 'none') {
                    $q->whereNull('project_id');
                } else {
                    $q->where('project_id', (int) $projectFilter);
                }
            })
            ->when(! empty($statusFilter), function ($q) use ($statusFilter) {
                $q->where('status', $statusFilter);
            });

        $statusMeta = AmAssetAssignment::STATUS_META;

        return DataTables::of($query->orderByDesc('issue_date')->orderByDesc('id'))
            ->addIndexColumn()
            ->addColumn('asset_col', function ($row) {
                $code = $row->asset && $row->asset->asset_code
                    ? '<span class="badge bg-light text-dark border me-1">' . e($row->asset->asset_code) . '</span>'
                    : '';
                $serial = $row->asset && $row->asset->serial_number
                    ? '<small class="text-muted d-block">Serial: ' . e($row->asset->serial_number) . '</small>'
                    : '';

                return '<div class="fw-bold text-dark">' . $code . e($row->asset->asset_name ?? 'N/A') . '</div>' . $serial;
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
                if ((int) $row->transferred_qty > 0) {
                    $extra[] = 'Transferred: ' . (int) $row->transferred_qty;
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
                    $html .= '<button type="button" class="btn btn-sm btn-outline-success rounded-circle am-return-asset" '
                        . 'data-id="' . $row->id . '" '
                        . 'data-asset="' . e($assetName) . '" '
                        . 'data-holder="' . e($holderName) . '" '
                        . 'data-pending="' . $pending . '" '
                        . 'title="Return / Damage / Lost Settlement" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-box-arrow-in-left fs-6"></i></button>';

                    $html .= '<button type="button" class="btn btn-sm btn-outline-info rounded-circle am-transfer-asset" '
                        . 'data-id="' . $row->id . '" '
                        . 'data-asset="' . e($assetName) . '" '
                        . 'data-holder="' . e($holderName) . '" '
                        . 'data-pending="' . $pending . '" '
                        . 'data-user_id="' . $row->user_id . '" '
                        . 'data-project_id="' . ($row->project_id ?? '') . '" '
                        . 'title="Transfer to Worker / Site" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-arrow-left-right fs-6"></i></button>';

                    $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle am-delete-assignment" '
                        . 'data-id="' . $row->id . '" '
                        . 'data-asset="' . e($assetName) . '" '
                        . 'data-holder="' . e($holderName) . '" '
                        . 'title="Void Assignment" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-x-circle fs-6"></i></button>';
                }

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
            'asset_id' => [
                'required',
                'integer',
                Rule::exists('am_assets', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn($query) => $query->where('company_id', $companyId)->where('status', 1)->whereIn('role', [User::ROLE_COMPANY_ADMIN, User::ROLE_USER])),
            ],
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'issued_qty' => 'required|integer|min:1|max:100000',
            'issue_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'handover_condition' => 'nullable|string|max:100',
            'expected_return_date' => 'nullable|date|after_or_equal:issue_date',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $remainingAvailable = 0;
        $issuedAssetId = (int) $validated['asset_id'];

        DB::beginTransaction();
        try {
            $asset = AmAsset::where('company_id', $companyId)
                ->where('status', 1)
                ->lockForUpdate()
                ->findOrFail($issuedAssetId);

            $qty = (int) $validated['issued_qty'];
            if ($qty > (int) $asset->available_qty) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => "Insufficient available stock for {$asset->asset_name}. Available: " . (int) $asset->available_qty,
                ], 422);
            }

            $asset->available_qty = (int) $asset->available_qty - $qty;
            $asset->updateConditionFromStock();
            $asset->save();
            $remainingAvailable = (int) $asset->available_qty;

            $projectId = ! empty($validated['project_id']) ? (int) $validated['project_id'] : null;
            $isSerialized = $asset->serial_number !== null;

            $existingAssignment = null;
            if (! $isSerialized) {
                $existingAssignment = AmAssetAssignment::where('company_id', $companyId)
                    ->where('asset_id', $asset->id)
                    ->where('user_id', (int) $validated['user_id'])
                    ->when(
                        $projectId !== null,
                        fn($q) => $q->where('project_id', $projectId),
                        fn($q) => $q->whereNull('project_id')
                    )
                    ->whereDate('issue_date', $validated['issue_date'])
                    ->whereIn('status', [AmAssetAssignment::STATUS_ISSUED, AmAssetAssignment::STATUS_PARTIAL])
                    ->where('returned_qty', 0)
                    ->where('damaged_qty', 0)
                    ->where('lost_qty', 0)
                    ->where('transferred_qty', 0)
                    ->lockForUpdate()
                    ->first();
            }

            if ($existingAssignment) {
                $mergedRemarks = $existingAssignment->remarks;
                if (! empty($validated['remarks'])) {
                    $mergedRemarks = $mergedRemarks
                        ? trim($mergedRemarks) . ' | ' . trim($validated['remarks'])
                        : trim($validated['remarks']);
                }

                $existingAssignment->update([
                    'issued_qty' => (int) $existingAssignment->issued_qty + $qty,
                    'expected_return_date' => $validated['expected_return_date'] ?? $existingAssignment->expected_return_date,
                    'remarks' => $mergedRemarks,
                ]);

                $assignment = $existingAssignment;
            } else {
                $assignment = AmAssetAssignment::create([
                    'company_id' => $companyId,
                    'asset_id' => $asset->id,
                    'user_id' => (int) $validated['user_id'],
                    'project_id' => $projectId,
                    'issued_qty' => $qty,
                    'returned_qty' => 0,
                    'damaged_qty' => 0,
                    'lost_qty' => 0,
                    'transferred_qty' => 0,
                    'issue_date' => $validated['issue_date'],
                    'handover_condition' => $validated['handover_condition'] ?? 'Good',
                    'expected_return_date' => $validated['expected_return_date'] ?? null,
                    'closed_date' => null,
                    'status' => AmAssetAssignment::STATUS_ISSUED,
                    'remarks' => $validated['remarks'] ?? null,
                    'issued_by' => auth()->id(),
                ]);
            }

            AmAssetLog::create([
                'company_id' => $companyId,
                'asset_id' => $asset->id,
                'assignment_id' => $assignment->id,
                'user_id' => (int) $validated['user_id'],
                'project_id' => $projectId,
                'action_type' => AmAssetLog::ACTION_ISSUE,
                'qty' => $qty,
                'occurred_on' => $validated['issue_date'],
                'condition_note' => Str::limit(($validated['handover_condition'] ?? 'Good') . '. ' . ($validated['remarks'] ?? ''), 255, ''),
                'performed_by' => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => $existingAssignment
                    ? 'Asset issued and merged with existing assignment for the same date.'
                    : 'Asset issued successfully.',
                'asset_id' => $issuedAssetId,
                'available_qty' => $remainingAvailable,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof ModelNotFoundException) {
                throw $e;
            }
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to issue asset: please try again.',
            ], 500);
        }
    }

    public function processReturn(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'return_qty' => 'required|integer|min:0|max:100000',
            'needs_repair_qty' => 'sometimes|integer|min:0|max:100000',
            'damaged_qty' => 'required|integer|min:0|max:100000',
            'lost_qty' => 'required|integer|min:0|max:100000',
            'action_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $retQty = (int) $validated['return_qty'];
        $needsRepairQty = (int) ($validated['needs_repair_qty'] ?? 0);
        $dmgQty = (int) $validated['damaged_qty'];
        $lostQty = (int) $validated['lost_qty'];
        $totalActionQty = $retQty + $needsRepairQty + $dmgQty + $lostQty;

        if ($totalActionQty < 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'Enter at least 1 unit across Good, Needs Repair, Damaged, or Lost.',
            ], 422);
        }

        $updatedAssetId = null;
        $updatedAvailableQty = 0;

        DB::beginTransaction();
        try {
            $assignment = AmAssetAssignment::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($assignment->issue_date->toDateString() > $validated['action_date']) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => 'The return date must be on or after the issue date.',
                ], 422);
            }

            $pendingQty = $assignment->pending_qty;
            if ($totalActionQty > $pendingQty) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => "Total quantity ({$totalActionQty}) exceeds pending in-hand units ({$pendingQty}).",
                ], 422);
            }

            $asset = AmAsset::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($assignment->asset_id);

            $asset->available_qty = (int) $asset->available_qty + $retQty;
            $asset->needs_repair_qty = (int) $asset->needs_repair_qty + $needsRepairQty;
            $asset->damaged_qty = (int) $asset->damaged_qty + $dmgQty;
            $asset->total_qty = max(0, (int) $asset->total_qty - $lostQty);
            $asset->updateConditionFromStock();
            $asset->save();
            $updatedAssetId = (int) $asset->id;
            $updatedAvailableQty = (int) $asset->available_qty;

            $newReturnedTotal = (int) $assignment->returned_qty + $retQty;
            $newNeedsRepairTotal = (int) ($assignment->needs_repair_qty ?? 0) + $needsRepairQty;
            $newDamagedTotal = (int) $assignment->damaged_qty + $dmgQty;
            $newLostTotal = (int) $assignment->lost_qty + $lostQty;
            $accountedTotal = $newReturnedTotal + $newNeedsRepairTotal + $newDamagedTotal + $newLostTotal + (int) $assignment->transferred_qty;

            $newStatus = AmAssetAssignment::STATUS_PARTIAL;
            $closedDate = null;
            if ($accountedTotal >= (int) $assignment->issued_qty) {
                $closedDate = $validated['action_date'];
                if ($newDamagedTotal > 0 || $newLostTotal > 0 || $newNeedsRepairTotal > 0) {
                    $newStatus = ($newReturnedTotal === 0 && $newNeedsRepairTotal === 0)
                        ? AmAssetAssignment::STATUS_DAMAGED_LOST
                        : AmAssetAssignment::STATUS_RETURNED;
                } else {
                    $newStatus = AmAssetAssignment::STATUS_RETURNED;
                }
            }

            $mergedRemarks = $assignment->remarks;
            if (! empty($validated['remarks'])) {
                $mergedRemarks = $mergedRemarks
                    ? trim($mergedRemarks) . ' | ' . trim($validated['remarks'])
                    : trim($validated['remarks']);
            }

            $assignment->update([
                'returned_qty' => $newReturnedTotal,
                'damaged_qty' => $newDamagedTotal,
                'lost_qty' => $newLostTotal,
                'closed_date' => $closedDate,
                'status' => $newStatus,
                'remarks' => $mergedRemarks,
            ]);

            foreach (
                [
                    AmAssetLog::ACTION_RETURN => $retQty,
                    AmAssetLog::ACTION_NEEDS_REPAIR => $needsRepairQty,
                    AmAssetLog::ACTION_DAMAGE => $dmgQty,
                    AmAssetLog::ACTION_LOSS => $lostQty,
                ] as $action => $quantity
            ) {
                if ($quantity === 0) {
                    continue;
                }

                $assignment->logs()->create([
                    'company_id' => $companyId,
                    'asset_id' => $asset->id,
                    'user_id' => $assignment->user_id,
                    'project_id' => $assignment->project_id,
                    'action_type' => $action,
                    'qty' => $quantity,
                    'occurred_on' => $validated['action_date'],
                    'condition_note' => Str::limit($validated['remarks'] ?? AmAssetLog::ACTION_LABELS[$action], 255, ''),
                    'performed_by' => auth()->id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Asset return/settlement recorded successfully.',
                'asset_id' => $updatedAssetId,
                'available_qty' => $updatedAvailableQty,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof ModelNotFoundException) {
                throw $e;
            }
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process return: please try again.',
            ], 500);
        }
    }

    public function transfer(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'transfer_qty' => 'required|integer|min:1|max:100000',
            'to_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn($query) => $query->where('company_id', $companyId)->where('status', 1)->whereIn('role', [User::ROLE_COMPANY_ADMIN, User::ROLE_USER])),
            ],
            'to_project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'transfer_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $transferQty = (int) $validated['transfer_qty'];
        $toUserId = (int) $validated['to_user_id'];
        $toProjectId = ! empty($validated['to_project_id']) ? (int) $validated['to_project_id'] : null;

        DB::beginTransaction();
        try {
            $oldAssignment = AmAssetAssignment::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            $pendingQty = $oldAssignment->pending_qty;
            if ($transferQty > $pendingQty) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => "Transfer quantity ({$transferQty}) exceeds pending in-hand units ({$pendingQty}).",
                ], 422);
            }

            if ($toUserId === (int) $oldAssignment->user_id && $toProjectId === ($oldAssignment->project_id ? (int) $oldAssignment->project_id : null)) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => 'Select a different worker or site for transfer.',
                ], 422);
            }

            if ($oldAssignment->issue_date->toDateString() > $validated['transfer_date']) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => 'The transfer date must be on or after the issue date.',
                ], 422);
            }

            $isFullyTransferred = $transferQty === $pendingQty;
            $oldAssignment->update([
                'transferred_qty' => (int) $oldAssignment->transferred_qty + $transferQty,
                'status' => $isFullyTransferred ? AmAssetAssignment::STATUS_TRANSFERRED : AmAssetAssignment::STATUS_PARTIAL,
                'closed_date' => $isFullyTransferred ? $validated['transfer_date'] : null,
            ]);

            $newAssignment = AmAssetAssignment::create([
                'company_id' => $companyId,
                'asset_id' => $oldAssignment->asset_id,
                'source_assignment_id' => $oldAssignment->id,
                'handover_condition' => $oldAssignment->handover_condition,
                'user_id' => $toUserId,
                'project_id' => $toProjectId,
                'issued_qty' => $transferQty,
                'returned_qty' => 0,
                'damaged_qty' => 0,
                'lost_qty' => 0,
                'transferred_qty' => 0,
                'issue_date' => $validated['transfer_date'],
                'expected_return_date' => null,
                'closed_date' => null,
                'status' => AmAssetAssignment::STATUS_ISSUED,
                'remarks' => $validated['remarks'] ?? 'Transferred asset',
                'issued_by' => auth()->id(),
            ]);

            AmAssetLog::create([
                'company_id' => $companyId,
                'asset_id' => $newAssignment->asset_id,
                'assignment_id' => $newAssignment->id,
                'user_id' => $toUserId,
                'project_id' => $toProjectId,
                'action_type' => AmAssetLog::ACTION_TRANSFER,
                'qty' => $transferQty,
                'occurred_on' => $validated['transfer_date'],
                'condition_note' => Str::limit($validated['remarks'] ?? 'Transferred to worker/site', 255, ''),
                'performed_by' => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Asset transferred successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof ModelNotFoundException) {
                throw $e;
            }
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to transfer asset: please try again.',
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $restoredAssetId = null;
        $restoredAvailableQty = 0;

        DB::beginTransaction();
        try {
            $assignment = AmAssetAssignment::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            $pendingQty = $assignment->pending_qty;
            if ($pendingQty < 1) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => 'This assignment has already been settled.',
                ], 422);
            }

            $asset = AmAsset::where('company_id', $companyId)->lockForUpdate()->findOrFail($assignment->asset_id);
            $asset->available_qty = (int) $asset->available_qty + $pendingQty;
            $asset->updateConditionFromStock();
            $asset->save();
            $restoredAssetId = (int) $asset->id;
            $restoredAvailableQty = (int) $asset->available_qty;

            $assignment->update([
                'status' => AmAssetAssignment::STATUS_VOIDED,
                'closed_date' => today(),
            ]);

            $assignment->logs()->create([
                'company_id' => $companyId,
                'asset_id' => $asset->id,
                'user_id' => $assignment->user_id,
                'project_id' => $assignment->project_id,
                'action_type' => AmAssetLog::ACTION_VOID,
                'qty' => $pendingQty,
                'occurred_on' => today(),
                'condition_note' => 'Assignment voided and pending units restored.',
                'performed_by' => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Assignment voided and available stock restored.',
                'asset_id' => $restoredAssetId,
                'available_qty' => $restoredAvailableQty,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof ModelNotFoundException) {
                throw $e;
            }
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete assignment: please try again.',
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $assignments = AmAssetAssignment::with([
            'asset:id,asset_name,asset_code,serial_number',
            'user:id,first_name,last_name,employee_code',
            'project:id,project_name',
        ])
            ->where('company_id', $companyId)
            ->when($request->filled('user_id'), fn($query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('project_id'), function ($query) use ($request) {
                return $request->input('project_id') === 'none'
                    ? $query->whereNull('project_id')
                    : $query->where('project_id', $request->integer('project_id'));
            })
            ->when($request->filled('status'), fn($query) => $query->where('status', $request->string('status')->toString()))
            ->orderByDesc('issue_date')
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('am.pdf.assignments', [
            'assignments' => $assignments,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ])->setPaper('a4', 'landscape');

        return $pdf->download('AM_Assignments_' . date('Ymd_His') . '.pdf');
    }
}
