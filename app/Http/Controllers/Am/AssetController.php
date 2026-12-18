<?php

namespace App\Http\Controllers\Am;

use App\Http\Controllers\Controller;
use App\Models\AmAsset;
use App\Models\AmAssetLog;
use App\Models\AmAssetTransaction;
use App\Models\AmVendor;
use App\Models\AmVendorPayment;
use App\Models\BaCompanyAccount;
use App\Models\BaTransaction;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class AssetController extends Controller
{
    private const LIFECYCLE_STOCK_SOURCES = [
        'available_qty'    => 'Available',
        'needs_repair_qty' => 'Needs Repair',
        'damaged_qty'      => 'Damaged',
    ];

    /**
     * Ensure a company has its system-default Cash account and return it.
     */
    private function resolveDefaultCashAccount(int $companyId, bool $forUpdate = false): BaCompanyAccount
    {
        $query = BaCompanyAccount::forCompany($companyId)
            ->where('is_system_default', true);

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        $cashAccount = $query->first();

        if ($cashAccount) {
            $cashAccount->paymentModes()->firstOrCreate([
                'company_id'   => $companyId,
                'payment_mode' => 'cash',
            ]);

            return $cashAccount;
        }

        $companyName = Company::whereKey($companyId)->value('company_name') ?: 'Company';

        $account = BaCompanyAccount::firstOrCreate(
            [
                'company_id'     => $companyId,
                'account_number' => 'CASH-' . $companyId,
            ],
            [
                'bank_name'           => 'Cash in Hand',
                'account_holder_name' => $companyName,
                'ifsc_code'           => null,
                'branch_name'         => null,
                'account_type'        => BaCompanyAccount::TYPE_CASH,
                'opening_balance'     => 0.00,
                'current_balance'     => 0.00,
                'is_default'          => false,
                'is_system_default'   => true,
                'status'              => 1,
                'notes'               => 'Default system cash account for cash payments and petty cash.',
            ]
        );

        if (! $account->is_system_default) {
            $account->update([
                'account_type'      => BaCompanyAccount::TYPE_CASH,
                'is_system_default' => true,
            ]);
        }

        $account->paymentModes()->firstOrCreate([
            'company_id'   => $companyId,
            'payment_mode' => 'cash',
        ]);

        return $account->fresh();
    }

    /**
     * Check whether an asset is eligible for archiving (zero stock, no movement, no linked payments).
     */
    private function isAssetArchivable(AmAsset $asset, int $companyId): bool
    {
        if ((int) $asset->total_qty > 0) {
            return false;
        }

        $hasStockMovement = (int) $asset->issued_qty > 0
            || (int) $asset->in_repair_qty > 0
            || (int) $asset->needs_repair_qty > 0
            || (int) $asset->damaged_qty > 0
            || (int) $asset->scrapped_qty > 0;

        if ($hasStockMovement) {
            return false;
        }

        $purchaseTxIds = $asset->relationLoaded('transactions')
            ? $asset->transactions->pluck('id')->filter()->values()->all()
            : $asset->transactions()
            ->where('company_id', $companyId)
            ->where('type', AmAssetTransaction::TYPE_PURCHASE)
            ->pluck('id')
            ->filter()
            ->values()
            ->all();

        if (! empty($purchaseTxIds)) {
            $hasVendorPayments = AmVendorPayment::where('company_id', $companyId)
                ->whereIn('asset_transaction_id', $purchaseTxIds)
                ->exists();

            if ($hasVendorPayments) {
                return false;
            }
        }

        $hasDirectBankTx = BaTransaction::where('company_id', $companyId)
            ->whereIn('source_module', [BaTransaction::SOURCE_AM_VENDOR_PAYMENT, BaTransaction::SOURCE_MANUAL])
            ->where('reference_id', $asset->id)
            ->exists();

        return ! $hasDirectBankTx;
    }

    public function index(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $vendors = AmVendor::forCompany($companyId)
            ->active()
            ->orderBy('vendor_name')
            ->get();

        $defaultCashAccount = DB::transaction(fn() => $this->resolveDefaultCashAccount($companyId, false));

        $bankAccounts = BaCompanyAccount::forCompany($companyId)
            ->active()
            ->orderByDesc('is_system_default')
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $data['title'] = 'AM - Assets & Machines';
        $data['conditionLabels'] = AmAsset::CONDITION_LABELS;
        $data['paymentModes'] = AmVendorPayment::MODES;
        $data['bankAccounts'] = $bankAccounts;
        $data['defaultCashAccountId'] = (int) $defaultCashAccount->id;
        $data['purchaseVendors'] = $vendors->filter(
            fn($v) => in_array($v->vendor_type, [AmVendor::TYPE_PURCHASE, AmVendor::TYPE_BOTH], true)
        )->values();
        $data['repairVendors'] = $vendors->filter(
            fn($v) => in_array($v->vendor_type, [AmVendor::TYPE_REPAIR, AmVendor::TYPE_BOTH], true)
        )->values();

        return view('am.assets', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $conditionFilter = $request->input('condition_status');
        $statusFilter = $request->input('status');

        $query = ($statusFilter === 'archived'
            ? AmAsset::onlyTrashed()
            : AmAsset::query())
            ->where('company_id', $companyId)
            ->with([
                'transactions' => fn($q) => $q->where('type', AmAssetTransaction::TYPE_PURCHASE)->orderByDesc('id'),
            ])
            ->when(! empty($conditionFilter), function ($q) use ($conditionFilter) {
                $q->where('condition_status', $conditionFilter);
            })
            ->when(
                $statusFilter !== null && $statusFilter !== '' && $statusFilter !== 'archived',
                function ($q) use ($statusFilter) {
                    $q->where('status', (int) $statusFilter);
                }
            );

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('asset_info', function ($row) {
                $codeBadge = $row->asset_code
                    ? '<span class="badge bg-light text-dark border me-1">' . e($row->asset_code) . '</span>'
                    : '';
                $cat = $row->category
                    ? '<small class="text-muted d-block">' . e($row->category) . '</small>'
                    : '';
                $serial = $row->serial_number
                    ? '<small class="d-block text-muted">Serial: ' . e($row->serial_number) . '</small>'
                    : '';

                return '<div class="fw-bold text-dark">' . $codeBadge . e($row->asset_name) . '</div>' . $cat . $serial;
            })
            ->addColumn('stock_col', function ($row) {
                $total = (int) $row->total_qty;
                $avail = (int) $row->available_qty;
                $inHand = $row->issued_qty;
                $repairOrDamaged = (int) $row->needs_repair_qty + (int) $row->damaged_qty + (int) $row->in_repair_qty;

                return '<div class="small">'
                    . '<span class="fw-bold text-dark">Total: ' . $total . '</span> | '
                    . '<span class="fw-bold text-success">Avail: ' . $avail . '</span>'
                    . '<div class="text-muted">Issued: ' . $inHand . ' | Repair / Damaged: ' . $repairOrDamaged . '</div>'
                    . '</div>';
            })
            ->addColumn('cost_col', function ($row) {
                return $row->purchase_cost !== null
                    ? '<span class="fw-semibold text-dark">&#8377;' . number_format((float) $row->purchase_cost, 2) . '</span>'
                    : '<span class="text-muted">-</span>';
            })
            ->addColumn('condition_badge', function ($row) {
                [$label, $badge] = match (true) {
                    $row->trashed() => ['Archived', 'secondary'],
                    $row->condition_status === AmAsset::CONDITION_RETIRED => ['Scrapped', 'secondary'],
                    (int) $row->in_repair_qty > 0 => ['Under Repair', 'warning text-dark'],
                    (int) $row->damaged_qty > 0 => ['Damaged', 'danger'],
                    (int) $row->needs_repair_qty > 0 => ['Needs Repair', 'warning text-dark'],
                    (int) $row->available_qty > 0 && (int) $row->status === 1 => ['Available', 'success'],
                    (int) $row->available_qty > 0 => ['Inactive', 'secondary'],
                    (int) $row->total_qty > 0 => ['Issued', 'primary'],
                    default => ['No Stock', 'secondary'],
                };

                return '<span class="badge bg-' . e($badge) . '">' . e($label) . '</span>';
            })
            ->addColumn('status_badge', function ($row) {
                if ($row->trashed()) {
                    return '<span class="badge bg-secondary">Archived</span>';
                }

                $checked = (int) $row->status === 1 ? 'checked' : '';

                return '<div class="form-check form-switch d-flex justify-content-center align-items-center mb-0">
                    <input class="form-check-input am-asset-status-toggle" type="checkbox" data-id="' . $row->id . '" ' . $checked . ' style="cursor:pointer; width:38px; height:20px;">
                </div>';
            })
            ->addColumn('action', function ($row) use ($companyId) {
                $latestPurchaseTx = $row->relationLoaded('transactions') && $row->transactions->isNotEmpty()
                    ? $row->transactions->first()
                    : null;
                $vendorId = $latestPurchaseTx?->vendor_id ?? '';

                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';

                $html .= '<a href="' . e(route('am.assets.history.index', $row->id)) . '" '
                    . 'class="btn btn-sm btn-outline-secondary rounded-circle" '
                    . 'title="View History" aria-label="View History" '
                    . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-clock-history fs-6" aria-hidden="true"></i></a>';

                if ($row->trashed()) {
                    $html .= '</div>';

                    return $html;
                }

                $canOpenQuickLifecycle = (int) $row->available_qty > 0
                    || (int) $row->needs_repair_qty > 0
                    || (int) $row->damaged_qty > 0;

                if ($canOpenQuickLifecycle) {
                    $html .= '<button type="button" class="btn btn-sm btn-outline-secondary rounded-circle am-open-lifecycle" '
                        . 'data-id="' . $row->id . '" '
                        . 'title="Repair &amp; Scrap" aria-label="Repair and Scrap" '
                        . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-arrow-repeat fs-6" aria-hidden="true"></i></button>';
                }

                if ((int) $row->in_repair_qty > 0) {
                    $html .= '<button type="button" class="btn btn-sm btn-outline-warning rounded-circle am-open-repair-return" '
                        . 'data-id="' . $row->id . '" '
                        . 'title="Receive Repair Return (' . (int) $row->in_repair_qty . ' at vendor)" '
                        . 'aria-label="Receive Repair Return" '
                        . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-wrench-adjustable-circle fs-6 text-dark" aria-hidden="true"></i></button>';
                }

                if ($row->serial_number === null) {
                    $html .= '<button type="button" class="btn btn-sm btn-outline-success rounded-circle am-add-stock" '
                        . 'data-id="' . $row->id . '" '
                        . 'data-name="' . e($row->asset_name) . '" '
                        . 'data-cost="' . e($row->purchase_cost ?? '') . '" '
                        . 'title="Add Stock Units" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-plus-circle fs-6"></i></button>';
                }

                $html .= '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle am-edit-asset" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-vendor_id="' . e($vendorId) . '" '
                    . 'data-asset_name="' . e($row->asset_name) . '" '
                    . 'data-asset_code="' . e($row->asset_code ?? '') . '" '
                    . 'data-serial_number="' . e($row->serial_number ?? '') . '" '
                    . 'data-category="' . e($row->category ?? '') . '" '
                    . 'data-total_qty="' . (int) $row->total_qty . '" '
                    . 'data-available_qty="' . (int) $row->available_qty . '" '
                    . 'data-purchase_cost="' . e($row->purchase_cost ?? '') . '" '
                    . 'data-condition_status="' . e($row->condition_status ?? AmAsset::CONDITION_ACTIVE) . '" '
                    . 'data-status="' . (int) $row->status . '" '
                    . 'data-notes="' . e($row->notes ?? '') . '" '
                    . 'title="Edit Asset" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-pencil fs-6"></i></button>';

                if ($this->isAssetArchivable($row, $companyId)) {
                    $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle am-delete-asset" '
                        . 'data-id="' . $row->id . '" '
                        . 'title="Archive Asset" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-archive fs-6"></i></button>';
                }

                $html .= '</div>';

                return $html;
            })
            ->rawColumns(['asset_info', 'stock_col', 'cost_col', 'condition_badge', 'status_badge', 'action'])
            ->make(true);
    }

    public function lifecycleData(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $asset = AmAsset::withTrashed()->where('company_id', $companyId)->findOrFail($id);

        $totalLostQty = (int) $asset->logs()
            ->where('action_type', AmAssetLog::ACTION_LOSS)
            ->sum('qty');

        $openRepairs = $asset->transactions()
            ->where('type', AmAssetTransaction::TYPE_REPAIR)
            ->whereNull('closed_on')
            ->orderBy('opened_on')
            ->orderBy('id')
            ->get()
            ->map(fn(AmAssetTransaction $repair) => [
                'id'                => $repair->id,
                'vendor_id'         => $repair->vendor_id,
                'vendor_name'       => $repair->vendor_name,
                'vendor_contact'    => $repair->vendor_contact,
                'quantity'          => (int) $repair->quantity,
                'opened_on'         => $repair->opened_on?->toDateString(),
                'opened_on_label'   => $repair->opened_on?->format('d-M-Y'),
                'expected_on_label' => $repair->expected_on?->format('d-M-Y'),
                'notes'             => $repair->notes,
                'receive_url'       => route('am.assets.repairs.receive', [$asset->id, $repair->id]),
            ])
            ->values();

        return response()->json([
            'asset' => [
                'id'               => $asset->id,
                'asset_name'       => $asset->asset_name,
                'asset_code'       => $asset->asset_code,
                'serial_number'    => $asset->serial_number,
                'trashed'          => $asset->trashed(),
                'status'           => (int) $asset->status,
                'available_qty'    => (int) $asset->available_qty,
                'issued_qty'       => (int) $asset->issued_qty,
                'needs_repair_qty' => (int) $asset->needs_repair_qty,
                'damaged_qty'      => (int) $asset->damaged_qty,
                'in_repair_qty'    => (int) $asset->in_repair_qty,
                'scrapped_qty'     => (int) $asset->scrapped_qty,
                'lost_qty'         => $totalLostQty,
            ],
            'open_repairs' => $openRepairs,
        ]);
    }

    public function sendForRepair(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $repair = $request->validate([
            'vendor_id'      => [
                'required',
                'integer',
                Rule::exists('am_vendors', 'id')->where(fn($q) => $q->where('company_id', $companyId)->where('status', 1)->whereNull('deleted_at')),
            ],
            'quantity'       => ['required', 'integer', 'min:1', 'max:100000'],
            'source'         => ['required', Rule::in(array_keys(self::LIFECYCLE_STOCK_SOURCES))],
            'vendor_contact' => ['nullable', 'string', 'max:150'],
            'opened_on'      => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'expected_on'    => ['nullable', 'date_format:Y-m-d', 'after_or_equal:opened_on'],
            'notes'          => ['required', 'string', 'max:1000'],
        ]);

        $vendor = AmVendor::forCompany($companyId)->active()->findOrFail((int) $repair['vendor_id']);
        $vendorContact = ! empty($repair['vendor_contact'])
            ? $repair['vendor_contact']
            : ($vendor->phone ?: ($vendor->email ?? null));

        DB::transaction(function () use ($request, $id, $repair, $vendor, $vendorContact, $companyId): void {
            $asset = AmAsset::withTrashed()->where('company_id', $companyId)->lockForUpdate()->findOrFail($id);
            $quantity = (int) $repair['quantity'];

            if ($quantity > (int) $asset->{$repair['source']}) {
                throw ValidationException::withMessages([
                    'quantity' => 'The selected stock condition does not have that many units.',
                ]);
            }

            $asset->{$repair['source']} = (int) $asset->{$repair['source']} - $quantity;
            $asset->in_repair_qty = (int) $asset->in_repair_qty + $quantity;
            $asset->updateConditionFromStock();
            $asset->save();

            $service = $asset->transactions()->create([
                ...collect($repair)->except('source')->all(),
                'vendor_id'             => $vendor->id,
                'parent_transaction_id' => null,
                'vendor_name'           => $vendor->vendor_name,
                'vendor_contact'        => $vendorContact,
                'type'                  => AmAssetTransaction::TYPE_REPAIR,
                'company_id'            => $asset->company_id,
                'created_by'            => auth()->id(),
            ]);

            $asset->logs()->create([
                'company_id'           => $asset->company_id,
                'action_type'          => AmAssetLog::ACTION_REPAIR_SENT,
                'qty'                  => $quantity,
                'occurred_on'          => $repair['opened_on'],
                'condition_note'       => Str::limit(trim($repair['notes']), 255, ''),
                'performed_by'         => auth()->id(),
                'asset_transaction_id' => $service->id,
            ]);
        }, 3);

        return response()->json([
            'status'  => 'success',
            'message' => 'Vendor repair recorded. The units are out of available stock.',
        ]);
    }

    public function receiveFromRepair(Request $request, int $id, int $repair): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $completion = $request->validate([
            'closed_on'            => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'repair_cost'          => ['required', 'numeric', 'min:0', 'max:999999999.99', 'decimal:0,2'],
            'invoice_number'       => ['nullable', 'string', 'max:100'],
            'completion_notes'     => ['nullable', 'string', 'max:1000'],
            'result'               => ['required', Rule::in(['available_qty', 'damaged_qty'])],
            'paid_amount'          => ['nullable', 'numeric', 'min:0', 'max:999999999.99', 'decimal:0,2'],
            'bank_account_id'      => [
                'nullable',
                'integer',
                Rule::exists('ba_company_accounts', 'id')->where(fn($q) => $q->where('company_id', $companyId)->where('status', 1)),
            ],
            'payment_mode'         => ['nullable', Rule::in(array_keys(AmVendorPayment::MODES))],
            'payment_reference_no' => ['nullable', 'string', 'max:120'],
            'payment_notes'        => ['nullable', 'string', 'max:500'],
        ]);

        $paidAmount = round((float) ($completion['paid_amount'] ?? 0), 2);

        DB::transaction(function () use ($request, $id, $repair, $completion, $paidAmount, $companyId): void {
            $asset = AmAsset::withTrashed()->where('company_id', $companyId)->lockForUpdate()->findOrFail($id);
            $service = $asset->transactions()
                ->where('company_id', $companyId)
                ->where('type', AmAssetTransaction::TYPE_REPAIR)
                ->lockForUpdate()
                ->findOrFail($repair);

            if ($service->closed_on || (int) $asset->in_repair_qty < (int) $service->quantity) {
                throw ValidationException::withMessages([
                    'closed_on' => 'This repair cannot be received again.',
                ]);
            }
            if ($service->opened_on->isAfter($completion['closed_on'])) {
                throw ValidationException::withMessages([
                    'closed_on' => 'The return date must be on or after the sent date.',
                ]);
            }

            $service->update([
                'closed_on'        => $completion['closed_on'],
                'repair_cost'      => round((float) $completion['repair_cost'], 2),
                'invoice_number'   => $completion['invoice_number'] ?? null,
                'completion_notes' => $completion['completion_notes'] ?? null,
            ]);

            $asset->in_repair_qty = (int) $asset->in_repair_qty - (int) $service->quantity;
            $asset->{$completion['result']} = (int) $asset->{$completion['result']} + (int) $service->quantity;
            $asset->updateConditionFromStock();
            $asset->save();

            $asset->logs()->create([
                'company_id'           => $asset->company_id,
                'action_type'          => AmAssetLog::ACTION_REPAIR_COMPLETED,
                'qty'                  => (int) $service->quantity,
                'occurred_on'          => $completion['closed_on'],
                'condition_note'       => Str::limit(
                    trim(self::LIFECYCLE_STOCK_SOURCES[$completion['result']] . '. ' . ($completion['completion_notes'] ?? '')),
                    255,
                    ''
                ),
                'performed_by'         => auth()->id(),
                'asset_transaction_id' => $service->id,
            ]);

            if ($paidAmount > 0) {
                $paymentMode = (int) ($completion['payment_mode'] ?? AmVendorPayment::MODE_CASH);
                $isCashMode = $paymentMode === (int) AmVendorPayment::MODE_CASH;

                $paymentRef = ! empty($completion['payment_reference_no'])
                    ? trim((string) $completion['payment_reference_no'])
                    : (! empty($completion['invoice_number']) ? trim((string) $completion['invoice_number']) : null);

                $vendor = $service->vendor_id
                    ? AmVendor::forCompany($companyId)->active()->find($service->vendor_id)
                    : null;

                $partyLabel = $vendor ? $vendor->vendor_name : ($service->vendor_name ?: 'Repair Vendor');
                $paymentNotes = ! empty($completion['payment_notes'])
                    ? trim((string) $completion['payment_notes'])
                    : 'Repair payment recorded for ' . $asset->asset_name;

                $bankAccountId = ! empty($completion['bank_account_id']) ? (int) $completion['bank_account_id'] : null;
                $bankTransactionId = null;
                $bankAccount = null;

                if ($bankAccountId !== null) {
                    /** @var BaCompanyAccount $bankAccount */
                    $bankAccount = BaCompanyAccount::forCompany($companyId)
                        ->active()
                        ->lockForUpdate()
                        ->findOrFail($bankAccountId);

                    $isSystemCash = (bool) $bankAccount->is_system_default
                        || (int) $bankAccount->account_type === BaCompanyAccount::TYPE_CASH;

                    if (! $isCashMode && $isSystemCash) {
                        throw ValidationException::withMessages([
                            'bank_account_id' => 'Default cash account can only be selected when Payment Mode is Cash.',
                        ]);
                    }
                } elseif ($isCashMode) {
                    $bankAccount = $this->resolveDefaultCashAccount($companyId, true);
                    $bankAccountId = $bankAccount->id;
                }

                if ($bankAccount !== null) {
                    $currentBalance = round((float) $bankAccount->current_balance, 2);
                    $isOdAccount = (int) $bankAccount->account_type === BaCompanyAccount::TYPE_OD
                        || strtoupper((string) $bankAccount->account_type) === 'OD';

                    if (! $isOdAccount && $currentBalance < $paidAmount) {
                        throw ValidationException::withMessages([
                            'bank_account_id' => 'Insufficient balance in ' . $bankAccount->bank_name . ' (Available: ₹' . number_format($currentBalance, 2) . ').',
                        ]);
                    }

                    $newBalance = round($currentBalance - $paidAmount, 2);
                    $bankAccount->current_balance = $newBalance;
                    $bankAccount->save();

                    $modeLabel = AmVendorPayment::MODES[$paymentMode] ?? 'Bank Transfer';
                    $modeCode = BaTransaction::resolvePaymentModeId($modeLabel);

                    $bankTxn = BaTransaction::create([
                        'company_id'       => $companyId,
                        'bank_account_id'  => $bankAccount->id,
                        'project_id'       => null,
                        'type'             => BaTransaction::TYPE_DEBIT,
                        'source_module'    => $vendor ? BaTransaction::SOURCE_AM_VENDOR_PAYMENT : BaTransaction::SOURCE_MANUAL,
                        'reference_id'     => null,
                        'amount'           => $paidAmount,
                        'balance_after'    => $newBalance,
                        'transaction_date' => $completion['closed_on'],
                        'payment_mode'     => $modeCode,
                        'reference_no'     => $isCashMode ? null : $paymentRef,
                        'notes'            => $paymentNotes . ' — Vendor: ' . $partyLabel,
                        'created_by'       => auth()->id(),
                    ]);

                    $bankTransactionId = $bankTxn->id;
                }

                if ($vendor) {
                    $payment = AmVendorPayment::create([
                        'company_id'           => $companyId,
                        'vendor_id'            => $vendor->id,
                        'asset_transaction_id' => $service->id,
                        'bank_account_id'      => $bankAccountId,
                        'bank_transaction_id'  => $bankTransactionId,
                        'amount'               => $paidAmount,
                        'payment_date'         => $completion['closed_on'],
                        'payment_mode'         => $paymentMode,
                        'reference_no'         => $isCashMode ? null : $paymentRef,
                        'notes'                => $paymentNotes,
                        'created_by'           => auth()->id(),
                    ]);

                    if ($bankTransactionId !== null) {
                        BaTransaction::where('id', $bankTransactionId)->update(['reference_id' => $payment->id]);
                    }
                } elseif ($bankTransactionId !== null) {
                    BaTransaction::where('id', $bankTransactionId)->update(['reference_id' => $asset->id]);
                }
            }
        }, 3);

        return response()->json([
            'status'  => 'success',
            'message' => 'Vendor return recorded and stock updated.',
        ]);
    }

    public function scrap(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $scrap = $request->validate([
            'quantity'    => ['required', 'integer', 'min:1', 'max:100000'],
            'source'      => ['required', Rule::in(array_keys(self::LIFECYCLE_STOCK_SOURCES))],
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes'       => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $id, $scrap, $companyId): void {
            $asset = AmAsset::withTrashed()->where('company_id', $companyId)->lockForUpdate()->findOrFail($id);
            $quantity = (int) $scrap['quantity'];

            if ($quantity > (int) $asset->{$scrap['source']}) {
                throw ValidationException::withMessages([
                    'quantity' => 'The selected stock condition does not have that many units.',
                ]);
            }

            $asset->{$scrap['source']} = (int) $asset->{$scrap['source']} - $quantity;
            $asset->total_qty = max(0, (int) $asset->total_qty - $quantity);
            $asset->scrapped_qty = (int) $asset->scrapped_qty + $quantity;
            $asset->updateConditionFromStock();
            $asset->save();

            $asset->logs()->create([
                'company_id'     => $asset->company_id,
                'action_type'    => AmAssetLog::ACTION_SCRAP,
                'qty'            => $quantity,
                'occurred_on'    => $scrap['occurred_on'],
                'condition_note' => Str::limit(trim($scrap['notes']), 255, ''),
                'performed_by'   => auth()->id(),
            ]);
        }, 3);

        return response()->json([
            'status'  => 'success',
            'message' => 'Scrap recorded and stock updated.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $request->merge([
            'asset_code' => $this->normalizeIdentifier($request->input('asset_code')),
            'serial_number' => $this->normalizeIdentifier($request->input('serial_number')),
        ]);

        $validated = $request->validate([
            'asset_name' => 'required|string|max:150',
            'asset_code' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('am_assets', 'asset_code')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId)->whereNotNull('asset_code');
                }),
            ],
            'serial_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('am_assets', 'serial_number')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId)->whereNotNull('serial_number');
                }),
            ],
            'vendor_id' => [
                'nullable',
                'integer',
                Rule::exists('am_vendors', 'id')->where(fn($q) => $q->where('company_id', $companyId)->where('status', 1)->whereNull('deleted_at')),
            ],
            'invoice_number' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:80',
            'total_qty' => 'required|integer|min:1|max:100000',
            'purchase_cost' => 'required|numeric|min:0|max:999999999.99',
            'condition_status' => ['required', Rule::in(array_keys(AmAsset::CONDITION_LABELS))],
            'status' => 'required|in:0,1',
            'notes' => 'nullable|string|max:1000',
            'paid_amount' => 'nullable|numeric|min:0|max:999999999.99|decimal:0,2',
            'bank_account_id' => [
                'nullable',
                'integer',
                Rule::exists('ba_company_accounts', 'id')->where(fn($q) => $q->where('company_id', $companyId)->where('status', 1)),
            ],
            'payment_mode' => ['nullable', Rule::in(array_keys(AmVendorPayment::MODES))],
            'payment_reference_no' => 'nullable|string|max:120',
            'payment_notes' => 'nullable|string|max:500',
        ]);

        $qty = (int) $validated['total_qty'];
        if (! empty($validated['serial_number']) && $qty > 1) {
            throw ValidationException::withMessages([
                'total_qty' => 'A machine with a serial number can only have 1 unit. Leave serial number blank to add multiple units.',
            ]);
        }

        $paidAmount = round((float) ($validated['paid_amount'] ?? 0), 2);

        DB::beginTransaction();
        try {
            $isRetired = $validated['condition_status'] === AmAsset::CONDITION_RETIRED;
            $isRepair = $validated['condition_status'] === AmAsset::CONDITION_REPAIR;
            $isActiveCondition = $validated['condition_status'] === AmAsset::CONDITION_ACTIVE;

            $asset = AmAsset::create([
                'company_id' => $companyId,
                'asset_name' => trim($validated['asset_name']),
                'asset_code' => $validated['asset_code'] ?? 'AM-' . Str::ulid(),
                'serial_number' => $validated['serial_number'] ?? null,
                'category' => isset($validated['category']) && trim($validated['category']) !== ''
                    ? trim($validated['category'])
                    : null,
                'total_qty' => $isRetired ? 0 : $qty,
                'available_qty' => $isActiveCondition ? $qty : 0,
                'needs_repair_qty' => $isRepair ? $qty : 0,
                'damaged_qty' => 0,
                'in_repair_qty' => 0,
                'scrapped_qty' => $isRetired ? $qty : 0,
                'purchase_cost' => $validated['purchase_cost'] ?? null,
                'condition_status' => $validated['condition_status'],
                'status' => (int) $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $transactionId = null;
            $vendor = null;

            if (! empty($validated['vendor_id'])) {
                $vendor = AmVendor::forCompany($companyId)->active()->findOrFail((int) $validated['vendor_id']);
            }

            if ($qty > 0 && ! $isRetired && $vendor) {
                $purchaseTx = AmAssetTransaction::create([
                    'company_id' => $companyId,
                    'asset_id' => $asset->id,
                    'vendor_id' => $vendor->id,
                    'parent_transaction_id' => null,
                    'type' => AmAssetTransaction::TYPE_PURCHASE,
                    'quantity' => $qty,
                    'unit_cost' => round((float) ($validated['purchase_cost'] ?? 0), 2),
                    'invoice_number' => ! empty($validated['invoice_number'])
                        ? trim((string) $validated['invoice_number'])
                        : null,
                    'vendor_name' => $vendor->vendor_name,
                    'vendor_contact' => $vendor->phone ?: ($vendor->email ?? null),
                    'opened_on' => today(),
                    'closed_on' => today(),
                    'notes' => $validated['notes'] ?? 'Initial asset purchase bill.',
                    'created_by' => auth()->id(),
                ]);
                $transactionId = $purchaseTx->id;
            }

            if ($paidAmount > 0) {
                $paymentMode = (int) ($validated['payment_mode'] ?? AmVendorPayment::MODE_CASH);
                $isCashMode = $paymentMode === (int) AmVendorPayment::MODE_CASH;

                $paymentRef = ! empty($validated['payment_reference_no'])
                    ? trim((string) $validated['payment_reference_no'])
                    : (! empty($validated['invoice_number']) ? trim((string) $validated['invoice_number']) : null);

                $partyLabel = $vendor ? $vendor->vendor_name : 'Direct / Third Party';
                $paymentNotes = ! empty($validated['payment_notes'])
                    ? trim((string) $validated['payment_notes'])
                    : 'Payment recorded while adding asset: ' . $asset->asset_name;

                $bankAccountId = ! empty($validated['bank_account_id']) ? (int) $validated['bank_account_id'] : null;
                $bankTransactionId = null;
                $bankAccount = null;

                if ($bankAccountId !== null) {
                    /** @var BaCompanyAccount $bankAccount */
                    $bankAccount = BaCompanyAccount::forCompany($companyId)
                        ->active()
                        ->lockForUpdate()
                        ->findOrFail($bankAccountId);

                    $isSystemCash = (bool) $bankAccount->is_system_default
                        || (int) $bankAccount->account_type === BaCompanyAccount::TYPE_CASH;

                    if (! $isCashMode && $isSystemCash) {
                        throw ValidationException::withMessages([
                            'bank_account_id' => 'Default cash account can only be selected when Payment Mode is Cash.',
                        ]);
                    }
                } elseif ($isCashMode) {
                    $bankAccount = $this->resolveDefaultCashAccount($companyId, true);
                    $bankAccountId = $bankAccount->id;
                }

                if ($bankAccount !== null) {
                    $currentBalance = round((float) $bankAccount->current_balance, 2);
                    $isOdAccount = (int) $bankAccount->account_type === BaCompanyAccount::TYPE_OD
                        || strtoupper((string) $bankAccount->account_type) === 'OD';

                    if (! $isOdAccount && $currentBalance < $paidAmount) {
                        throw ValidationException::withMessages([
                            'bank_account_id' => 'Insufficient balance in ' . $bankAccount->bank_name . ' (Available: ₹' . number_format($currentBalance, 2) . ').',
                        ]);
                    }

                    $newBalance = round($currentBalance - $paidAmount, 2);
                    $bankAccount->current_balance = $newBalance;
                    $bankAccount->save();

                    $modeLabel = AmVendorPayment::MODES[$paymentMode] ?? 'Bank Transfer';
                    $modeCode = BaTransaction::resolvePaymentModeId($modeLabel);

                    $bankTxn = BaTransaction::create([
                        'company_id'       => $companyId,
                        'bank_account_id'  => $bankAccount->id,
                        'project_id'       => null,
                        'type'             => BaTransaction::TYPE_DEBIT,
                        'source_module'    => $vendor ? BaTransaction::SOURCE_AM_VENDOR_PAYMENT : BaTransaction::SOURCE_MANUAL,
                        'reference_id'     => null,
                        'amount'           => $paidAmount,
                        'balance_after'    => $newBalance,
                        'transaction_date' => today()->toDateString(),
                        'payment_mode'     => $modeCode,
                        'reference_no'     => $isCashMode ? null : $paymentRef,
                        'notes'            => $paymentNotes . ' — ' . ($vendor ? 'Vendor: ' : 'Party: ') . $partyLabel,
                        'created_by'       => auth()->id(),
                    ]);

                    $bankTransactionId = $bankTxn->id;
                }

                if ($vendor) {
                    $payment = AmVendorPayment::create([
                        'company_id'           => $companyId,
                        'vendor_id'            => $vendor->id,
                        'asset_transaction_id' => $transactionId,
                        'bank_account_id'      => $bankAccountId,
                        'bank_transaction_id'  => $bankTransactionId,
                        'amount'               => $paidAmount,
                        'payment_date'         => today()->toDateString(),
                        'payment_mode'         => $paymentMode,
                        'reference_no'         => $isCashMode ? null : $paymentRef,
                        'notes'                => $paymentNotes,
                        'created_by'           => auth()->id(),
                    ]);

                    if ($bankTransactionId !== null) {
                        BaTransaction::where('id', $bankTransactionId)->update(['reference_id' => $payment->id]);
                    }
                } elseif ($bankTransactionId !== null) {
                    BaTransaction::where('id', $bankTransactionId)->update(['reference_id' => $asset->id]);
                }
            }

            if ($qty > 0 && ! $isRetired) {
                AmAssetLog::create([
                    'company_id' => $companyId,
                    'asset_id' => $asset->id,
                    'assignment_id' => null,
                    'user_id' => null,
                    'project_id' => null,
                    'asset_transaction_id' => $transactionId,
                    'action_type' => AmAssetLog::ACTION_STOCK_IN,
                    'qty' => $qty,
                    'occurred_on' => today(),
                    'condition_note' => $transactionId
                        ? 'Opening stock received from vendor.'
                        : 'Opening stock recorded.',
                    'performed_by' => auth()->id(),
                ]);
            }

            if ((int) $asset->scrapped_qty > 0) {
                $asset->logs()->create([
                    'company_id' => $companyId,
                    'action_type' => AmAssetLog::ACTION_SCRAP,
                    'qty' => (int) $asset->scrapped_qty,
                    'occurred_on' => today(),
                    'condition_note' => 'Opening stock recorded as scrap.',
                    'performed_by' => auth()->id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Asset added successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof ValidationException || $e instanceof ModelNotFoundException) {
                throw $e;
            }
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to add asset: please try again.',
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $asset = AmAsset::where('company_id', $companyId)->findOrFail($id);

        $request->merge([
            'asset_code'    => $this->normalizeIdentifier($request->input('asset_code')),
            'serial_number' => $this->normalizeIdentifier($request->input('serial_number')),
        ]);

        $validated = $request->validate([
            'asset_name' => 'required|string|max:150',
            'asset_code' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('am_assets', 'asset_code')
                    ->where(function ($query) use ($companyId) {
                        return $query->where('company_id', $companyId)->whereNotNull('asset_code');
                    })
                    ->ignore($asset->id),
            ],
            'serial_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('am_assets', 'serial_number')
                    ->where(function ($query) use ($companyId) {
                        return $query->where('company_id', $companyId)->whereNotNull('serial_number');
                    })
                    ->ignore($asset->id),
            ],
            'category' => 'nullable|string|max:80',
            'status'   => 'required|in:0,1',
            'notes'    => 'nullable|string|max:1000',
        ]);

        if (! empty($validated['serial_number']) && (int) $asset->total_qty > 1) {
            throw ValidationException::withMessages([
                'serial_number' => 'Cannot assign a serial number to an asset with more than 1 unit.',
            ]);
        }

        DB::beginTransaction();
        try {
            $lockedAsset = AmAsset::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            $lockedAsset->update([
                'asset_name'    => trim($validated['asset_name']),
                'asset_code'    => $validated['asset_code'],
                'serial_number' => $validated['serial_number'],
                'category'      => isset($validated['category']) && trim($validated['category']) !== ''
                    ? trim($validated['category'])
                    : null,
                'status'        => (int) $validated['status'],
                'notes'         => $validated['notes'] ?? null,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Asset updated successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof ValidationException || $e instanceof ModelNotFoundException) {
                throw $e;
            }
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update asset: please try again.',
            ], 500);
        }
    }

    public function addStock(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $validated = $request->validate([
            'add_qty' => 'required|integer|min:1|max:100000',
            'vendor_id' => [
                'nullable',
                'integer',
                Rule::exists('am_vendors', 'id')->where(fn($q) => $q->where('company_id', $companyId)->where('status', 1)->whereNull('deleted_at')),
            ],
            'unit_cost' => 'nullable|numeric|min:0|max:999999999.99',
            'invoice_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:255',
            'paid_amount' => 'nullable|numeric|min:0|max:999999999.99|decimal:0,2',
            'bank_account_id' => [
                'nullable',
                'integer',
                Rule::exists('ba_company_accounts', 'id')->where(fn($q) => $q->where('company_id', $companyId)->where('status', 1)),
            ],
            'payment_mode' => ['nullable', Rule::in(array_keys(AmVendorPayment::MODES))],
            'payment_reference_no' => 'nullable|string|max:120',
            'payment_notes' => 'nullable|string|max:500',
        ]);

        $paidAmount = round((float) ($validated['paid_amount'] ?? 0), 2);

        DB::beginTransaction();
        try {
            $asset = AmAsset::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($asset->serial_number !== null) {
                throw ValidationException::withMessages([
                    'add_qty' => 'Cannot add additional stock units to a serialized machine. Create a separate asset record instead.',
                ]);
            }

            $addQty = (int) $validated['add_qty'];
            $asset->total_qty = (int) $asset->total_qty + $addQty;
            $asset->available_qty = (int) $asset->available_qty + $addQty;
            if (array_key_exists('unit_cost', $validated) && $validated['unit_cost'] !== null && $validated['unit_cost'] !== '') {
                $asset->purchase_cost = round((float) $validated['unit_cost'], 2);
            }
            $asset->updateConditionFromStock();
            $asset->save();

            $transactionId = null;
            $vendor = null;

            if (! empty($validated['vendor_id'])) {
                $vendor = AmVendor::forCompany($companyId)->active()->find((int) $validated['vendor_id']);
                if ($vendor) {
                    $unitCost = (array_key_exists('unit_cost', $validated) && $validated['unit_cost'] !== null && $validated['unit_cost'] !== '')
                        ? round((float) $validated['unit_cost'], 2)
                        : round((float) ($asset->purchase_cost ?? 0), 2);

                    $purchaseTx = AmAssetTransaction::create([
                        'company_id' => $companyId,
                        'asset_id' => $asset->id,
                        'vendor_id' => $vendor->id,
                        'parent_transaction_id' => null,
                        'type' => AmAssetTransaction::TYPE_PURCHASE,
                        'quantity' => $addQty,
                        'unit_cost' => $unitCost,
                        'invoice_number' => ! empty($validated['invoice_number'])
                            ? trim((string) $validated['invoice_number'])
                            : null,
                        'vendor_name' => $vendor->vendor_name,
                        'vendor_contact' => $vendor->phone ?: ($vendor->email ?? null),
                        'opened_on' => today(),
                        'closed_on' => today(),
                        'notes' => $validated['notes'] ?? 'Additional stock received from vendor.',
                        'created_by' => auth()->id(),
                    ]);
                    $transactionId = $purchaseTx->id;
                }
            }

            if ($paidAmount > 0) {
                $paymentMode = (int) ($validated['payment_mode'] ?? AmVendorPayment::MODE_CASH);
                $isCashMode = $paymentMode === (int) AmVendorPayment::MODE_CASH;

                $paymentRef = ! empty($validated['payment_reference_no'])
                    ? trim((string) $validated['payment_reference_no'])
                    : (! empty($validated['invoice_number']) ? trim((string) $validated['invoice_number']) : null);

                $partyLabel = $vendor ? $vendor->vendor_name : 'Direct / Third Party';
                $paymentNotes = ! empty($validated['payment_notes'])
                    ? trim((string) $validated['payment_notes'])
                    : 'Payment recorded while adding stock (' . $addQty . ' unit(s)): ' . $asset->asset_name;

                $bankAccountId = ! empty($validated['bank_account_id']) ? (int) $validated['bank_account_id'] : null;
                $bankTransactionId = null;
                $bankAccount = null;

                if ($bankAccountId !== null) {
                    /** @var BaCompanyAccount $bankAccount */
                    $bankAccount = BaCompanyAccount::forCompany($companyId)
                        ->active()
                        ->lockForUpdate()
                        ->findOrFail($bankAccountId);

                    $isSystemCash = (bool) $bankAccount->is_system_default
                        || (int) $bankAccount->account_type === BaCompanyAccount::TYPE_CASH;

                    if (! $isCashMode && $isSystemCash) {
                        throw ValidationException::withMessages([
                            'bank_account_id' => 'Default cash account can only be selected when Payment Mode is Cash.',
                        ]);
                    }
                } elseif ($isCashMode) {
                    $bankAccount = $this->resolveDefaultCashAccount($companyId, true);
                    $bankAccountId = $bankAccount->id;
                }

                if ($bankAccount !== null) {
                    $currentBalance = round((float) $bankAccount->current_balance, 2);
                    $isOdAccount = (int) $bankAccount->account_type === BaCompanyAccount::TYPE_OD
                        || strtoupper((string) $bankAccount->account_type) === 'OD';

                    if (! $isOdAccount && $currentBalance < $paidAmount) {
                        throw ValidationException::withMessages([
                            'bank_account_id' => 'Insufficient balance in ' . $bankAccount->bank_name . ' (Available: ₹' . number_format($currentBalance, 2) . ').',
                        ]);
                    }

                    $newBalance = round($currentBalance - $paidAmount, 2);
                    $bankAccount->current_balance = $newBalance;
                    $bankAccount->save();

                    $modeLabel = AmVendorPayment::MODES[$paymentMode] ?? 'Bank Transfer';
                    $modeCode = BaTransaction::resolvePaymentModeId($modeLabel);

                    $bankTxn = BaTransaction::create([
                        'company_id'       => $companyId,
                        'bank_account_id'  => $bankAccount->id,
                        'project_id'       => null,
                        'type'             => BaTransaction::TYPE_DEBIT,
                        'source_module'    => $vendor ? BaTransaction::SOURCE_AM_VENDOR_PAYMENT : BaTransaction::SOURCE_MANUAL,
                        'reference_id'     => null,
                        'amount'           => $paidAmount,
                        'balance_after'    => $newBalance,
                        'transaction_date' => today()->toDateString(),
                        'payment_mode'     => $modeCode,
                        'reference_no'     => $isCashMode ? null : $paymentRef,
                        'notes'            => $paymentNotes . ' — ' . ($vendor ? 'Vendor: ' : 'Party: ') . $partyLabel,
                        'created_by'       => auth()->id(),
                    ]);

                    $bankTransactionId = $bankTxn->id;
                }

                if ($vendor) {
                    $payment = AmVendorPayment::create([
                        'company_id'           => $companyId,
                        'vendor_id'            => $vendor->id,
                        'asset_transaction_id' => $transactionId,
                        'bank_account_id'      => $bankAccountId,
                        'bank_transaction_id'  => $bankTransactionId,
                        'amount'               => $paidAmount,
                        'payment_date'         => today()->toDateString(),
                        'payment_mode'         => $paymentMode,
                        'reference_no'         => $isCashMode ? null : $paymentRef,
                        'notes'                => $paymentNotes,
                        'created_by'           => auth()->id(),
                    ]);

                    if ($bankTransactionId !== null) {
                        BaTransaction::where('id', $bankTransactionId)->update(['reference_id' => $payment->id]);
                    }
                } elseif ($bankTransactionId !== null) {
                    BaTransaction::where('id', $bankTransactionId)->update(['reference_id' => $asset->id]);
                }
            }

            AmAssetLog::create([
                'company_id' => $companyId,
                'asset_id' => $asset->id,
                'assignment_id' => null,
                'user_id' => null,
                'project_id' => null,
                'asset_transaction_id' => $transactionId,
                'action_type' => AmAssetLog::ACTION_STOCK_IN,
                'qty' => $addQty,
                'occurred_on' => today(),
                'condition_note' => $validated['notes'] ?? ($transactionId ? 'Stock received from vendor.' : 'Manual stock received.'),
                'performed_by' => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => "{$addQty} unit(s) added to stock.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof ValidationException || $e instanceof ModelNotFoundException) {
                throw $e;
            }
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to add stock: please try again.',
            ], 500);
        }
    }

    public function updateStatus(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $validated = $request->validate([
            'id' => [
                'required',
                'integer',
                Rule::exists('am_assets', 'id')->where(fn($query) => $query->where('company_id', $companyId)),
            ],
            'status' => 'required|in:0,1',
        ]);

        $asset = AmAsset::where('company_id', $companyId)->findOrFail((int) $validated['id']);
        $asset->status = (int) $validated['status'];
        $asset->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Asset status updated successfully.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        DB::transaction(function () use ($companyId, $id): void {
            $asset = AmAsset::where('company_id', $companyId)
                ->with(['transactions' => fn($q) => $q->where('type', AmAssetTransaction::TYPE_PURCHASE)])
                ->lockForUpdate()
                ->findOrFail($id);

            if ((int) $asset->total_qty > 0) {
                throw ValidationException::withMessages([
                    'asset' => 'Cannot archive asset while stock quantity is greater than 0.',
                ]);
            }

            $hasStockMovement = (int) $asset->issued_qty > 0
                || (int) $asset->in_repair_qty > 0
                || (int) $asset->needs_repair_qty > 0
                || (int) $asset->damaged_qty > 0
                || (int) $asset->scrapped_qty > 0;

            if ($hasStockMovement) {
                throw ValidationException::withMessages([
                    'asset' => 'Cannot archive asset after stock is issued, repaired, damaged, or scrapped.',
                ]);
            }

            $purchaseTxIds = $asset->transactions->pluck('id')->filter()->values()->all();
            if (! empty($purchaseTxIds)) {
                $hasVendorPayments = AmVendorPayment::where('company_id', $companyId)
                    ->whereIn('asset_transaction_id', $purchaseTxIds)
                    ->exists();

                if ($hasVendorPayments) {
                    throw ValidationException::withMessages([
                        'asset' => 'Cannot archive asset with recorded vendor payments.',
                    ]);
                }
            }

            $hasDirectBankTx = BaTransaction::where('company_id', $companyId)
                ->whereIn('source_module', [BaTransaction::SOURCE_AM_VENDOR_PAYMENT, BaTransaction::SOURCE_MANUAL])
                ->where('reference_id', $asset->id)
                ->exists();

            if ($hasDirectBankTx) {
                throw ValidationException::withMessages([
                    'asset' => 'Cannot archive asset with linked bank or cash ledger entries.',
                ]);
            }

            $purchaseTxs = $asset->transactions()
                ->where('company_id', $companyId)
                ->where('type', AmAssetTransaction::TYPE_PURCHASE)
                ->lockForUpdate()
                ->get();

            foreach ($purchaseTxs as $pTx) {
                $pTx->logs()->delete();
                $pTx->delete();
            }

            $asset->total_qty = 0;
            $asset->available_qty = 0;
            $asset->needs_repair_qty = 0;
            $asset->damaged_qty = 0;
            $asset->in_repair_qty = 0;
            $asset->updateConditionFromStock();
            $asset->save();

            $asset->logs()->create([
                'company_id' => $companyId,
                'action_type' => AmAssetLog::ACTION_ARCHIVE,
                'qty' => 0,
                'occurred_on' => today(),
                'condition_note' => 'Asset archived.',
                'performed_by' => auth()->id(),
            ]);

            $asset->delete();
        }, 3);

        return response()->json(['status' => 'success', 'message' => 'Asset archived successfully.']);
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $statusFilter = $request->input('status');

        $assets = ($statusFilter === 'archived'
            ? AmAsset::onlyTrashed()
            : AmAsset::query())
            ->where('company_id', $companyId)
            ->when($request->filled('condition_status'), fn($query) => $query->where('condition_status', $request->string('condition_status')->toString()))
            ->when(
                $statusFilter !== null && $statusFilter !== '' && $statusFilter !== 'archived',
                fn($query) => $query->where('status', (int) $statusFilter)
            )
            ->orderBy('asset_name')
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('am.pdf.assets', [
            'assets' => $assets,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ]);

        return $pdf->download('AM_Assets_' . date('Ymd_His') . '.pdf');
    }

    private function normalizeIdentifier(mixed $identifier): mixed
    {
        return is_string($identifier) && trim($identifier) !== '' ? Str::upper(trim($identifier)) : null;
    }
}
