<?php

namespace App\Http\Controllers\Am;

use App\Http\Controllers\Controller;
use App\Models\AmAssetTransaction;
use App\Models\AmVendor;
use App\Models\AmVendorPayment;
use App\Models\BaCompanyAccount;
use App\Models\BaTransaction;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class VendorController extends Controller
{
    public function index()
    {
        $companyId = auth()->user()->company_id;

        $bankAccounts = BaCompanyAccount::forCompany($companyId)
            ->active()
            ->orderByDesc('is_system_default')
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        return view('am.vendors', [
            'title' => 'AM - Vendors',
            'vendorTypes' => AmVendor::TYPE_LABELS,
            'paymentModes' => AmVendorPayment::MODES,
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;
        $typeFilter = $request->input('vendor_type');
        $statusFilter = $request->input('status');

        $query = AmVendor::forCompany($companyId)
            ->when(! empty($typeFilter), fn($q) => $q->where('vendor_type', $typeFilter))
            ->when($statusFilter !== null && $statusFilter !== '', fn($q) => $q->where('status', (int) $statusFilter));

        $typeLabels = AmVendor::TYPE_LABELS;

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('vendor_info', function ($row) {
                $code = $row->vendor_code
                    ? '<span class="badge bg-light text-dark border me-1">' . e($row->vendor_code) . '</span>'
                    : '';
                $addr = $row->address
                    ? '<small class="text-muted d-block">' . e(Str::limit($row->address, 70)) . '</small>'
                    : '';

                return '<div class="fw-bold text-dark">' . $code . e($row->vendor_name) . '</div>' . $addr;
            })
            ->addColumn('type_badge', function ($row) use ($typeLabels) {
                $label = $typeLabels[$row->vendor_type] ?? ucfirst((string) $row->vendor_type);
                $badge = match ($row->vendor_type) {
                    AmVendor::TYPE_PURCHASE => 'success',
                    AmVendor::TYPE_REPAIR => 'warning text-dark',
                    default => 'primary',
                };

                return '<span class="badge bg-' . $badge . '">' . e($label) . '</span>';
            })
            ->addColumn('contact_col', function ($row) {
                $parts = [];
                if ($row->contact_person) {
                    $parts[] = '<div class="fw-semibold text-dark">' . e($row->contact_person) . '</div>';
                }
                if ($row->phone) {
                    $parts[] = '<small class="text-muted d-block"><i class="bi bi-telephone me-1"></i>' . e($row->phone) . '</small>';
                }
                if ($row->email) {
                    $parts[] = '<small class="text-muted d-block">' . e($row->email) . '</small>';
                }

                return ! empty($parts) ? implode('', $parts) : '<span class="text-muted">-</span>';
            })
            ->addColumn('balance_due_col', function ($row) {
                $summary = $row->getLedgerSummary();
                $due = (float) ($summary['balance_due'] ?? 0);
                $billed = (float) ($summary['total_billed'] ?? 0);

                if ($due > 0) {
                    return '<span class="fw-bold text-danger">&#8377;' . number_format($due, 2) . '</span>'
                        . '<small class="text-muted d-block">Billed: &#8377;' . number_format($billed, 2) . '</small>';
                }

                if ($due < 0) {
                    return '<span class="fw-bold text-info">&#8377;' . number_format(abs($due), 2) . '</span>'
                        . '<small class="text-muted d-block">Advance</small>';
                }

                return '<span class="badge bg-light text-success border">Settled (&#8377;0.00)</span>';
            })
            ->addColumn('status_badge', function ($row) {
                $checked = (int) $row->status === 1 ? 'checked' : '';

                return '<div class="form-check form-switch d-flex justify-content-center align-items-center mb-0">
                    <input class="form-check-input am-vendor-status-toggle" type="checkbox" data-id="' . $row->id . '" ' . $checked . ' style="cursor:pointer; width:38px; height:20px;">
                </div>';
            })
            ->addColumn('action', function ($row) {
                return '<div class="d-flex align-items-center justify-content-center gap-1">'
                    . '<button type="button" class="btn btn-sm btn-outline-success rounded-circle am-open-vendor-ledger" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-name="' . e($row->vendor_name) . '" '
                    . 'title="Vendor Ledger / Payments" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-journal-text fs-6"></i></button>'
                    . '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle am-edit-vendor" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-vendor_name="' . e($row->vendor_name) . '" '
                    . 'data-vendor_code="' . e($row->vendor_code ?? '') . '" '
                    . 'data-vendor_type="' . e($row->vendor_type) . '" '
                    . 'data-contact_person="' . e($row->contact_person ?? '') . '" '
                    . 'data-phone="' . e($row->phone ?? '') . '" '
                    . 'data-email="' . e($row->email ?? '') . '" '
                    . 'data-address="' . e($row->address ?? '') . '" '
                    . 'data-notes="' . e($row->notes ?? '') . '" '
                    . 'data-status="' . (int) $row->status . '" '
                    . 'title="Edit Vendor" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-pencil fs-6"></i></button>'
                    . '</div>';
            })
            ->rawColumns(['vendor_info', 'type_badge', 'contact_col', 'balance_due_col', 'status_badge', 'action'])
            ->make(true);
    }

    public function ledger(Request $request, int $id): JsonResponse
    {
        $companyId = $request->user()->company_id;
        $vendor = AmVendor::forCompany($companyId)->findOrFail($id);

        $rawTransactions = $vendor->transactions()
            ->with('asset:id,asset_name,asset_code')
            ->orderByDesc('opened_on')
            ->orderByDesc('id')
            ->get();

        $bills = $rawTransactions
            ->map(function (AmAssetTransaction $tx) {
                $txType = (int) $tx->type;
                $isPurchase = $txType === AmAssetTransaction::TYPE_PURCHASE;
                $isReturn = $txType === AmAssetTransaction::TYPE_PURCHASE_RETURN;
                $isRepair = $txType === AmAssetTransaction::TYPE_REPAIR;

                $amount = match (true) {
                    $isPurchase => round((float) $tx->quantity * (float) ($tx->unit_cost ?? 0), 2),
                    $isReturn => -round((float) $tx->quantity * (float) ($tx->unit_cost ?? 0), 2),
                    $isRepair && $tx->closed_on => round((float) ($tx->repair_cost ?? 0), 2),
                    default => 0.00,
                };

                return [
                    'id' => $tx->id,
                    'type' => $txType,
                    'type_label' => AmAssetTransaction::TYPE_LABELS[$txType] ?? 'Transaction',
                    'date_label' => ($tx->closed_on ?? $tx->opened_on)?->format('d-M-Y') ?? '-',
                    'invoice_number' => $tx->invoice_number ?: '-',
                    'asset_name' => $tx->asset?->asset_name ?? 'Asset',
                    'quantity' => (int) $tx->quantity,
                    'is_pending_repair' => $isRepair && ! $tx->closed_on,
                    'amount' => $amount,
                ];
            })
            ->values();

        $billOptions = $rawTransactions
            ->filter(function (AmAssetTransaction $tx) {
                $txType = (int) $tx->type;
                if ($txType === AmAssetTransaction::TYPE_PURCHASE) {
                    return round((float) $tx->quantity * (float) ($tx->unit_cost ?? 0), 2) > 0;
                }
                if ($txType === AmAssetTransaction::TYPE_REPAIR && $tx->closed_on) {
                    return round((float) ($tx->repair_cost ?? 0), 2) > 0;
                }

                return false;
            })
            ->map(function (AmAssetTransaction $tx) {
                $txType = (int) $tx->type;
                $isPurchase = $txType === AmAssetTransaction::TYPE_PURCHASE;
                $amount = $isPurchase
                    ? round((float) $tx->quantity * (float) ($tx->unit_cost ?? 0), 2)
                    : round((float) ($tx->repair_cost ?? 0), 2);
                $inv = $tx->invoice_number
                    ? 'Inv #' . $tx->invoice_number
                    : ($isPurchase ? 'Purchase #' . $tx->id : 'Repair #' . $tx->id);
                $asset = $tx->asset?->asset_name ?? 'Asset';

                return [
                    'id' => $tx->id,
                    'label' => $inv . ' — ' . $asset . ' (₹' . number_format($amount, 2) . ')',
                ];
            })
            ->values();

        $payments = $vendor->payments()
            ->with([
                'transaction:id,type,invoice_number',
                'bankAccount:id,bank_name,account_number,account_type',
                'bankTransaction:id,balance_after,reference_no',
            ])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (AmVendorPayment $payment) {
                $tx = $payment->transaction;
                $billRef = null;
                if ($tx) {
                    $typeLabel = AmAssetTransaction::TYPE_LABELS[(int) $tx->type] ?? 'Txn';
                    $billRef = $tx->invoice_number
                        ? 'Bill: ' . $tx->invoice_number
                        : $typeLabel . ' #' . $tx->id;
                }

                $bankInfo = null;
                if ($payment->bankAccount) {
                    $accNo = (string) $payment->bankAccount->account_number;
                    $masked = strlen($accNo) > 4 ? '••' . substr($accNo, -4) : $accNo;
                    $bankInfo = $payment->bankAccount->bank_name . ' (' . $masked . ')';
                }

                $balanceAfter = $payment->bankTransaction?->balance_after !== null
                    ? round((float) $payment->bankTransaction->balance_after, 2)
                    : null;

                return [
                    'id' => $payment->id,
                    'amount' => round((float) $payment->amount, 2),
                    'payment_date_label' => $payment->payment_date?->format('d-M-Y') ?? '-',
                    'payment_mode' => (int) $payment->payment_mode,
                    'payment_mode_label' => AmVendorPayment::MODES[(int) $payment->payment_mode] ?? 'Cash',
                    'reference_no' => $payment->reference_no ?: ($payment->bankTransaction?->reference_no ?: '-'),
                    'bank_account_id' => $payment->bank_account_id,
                    'bank_info' => $bankInfo,
                    'bank_transaction_id' => $payment->bank_transaction_id,
                    'balance_after' => $balanceAfter,
                    'bill_ref' => $billRef,
                    'notes' => $payment->notes ?: '-',
                ];
            })
            ->values();

        return response()->json([
            'vendor' => [
                'id' => $vendor->id,
                'vendor_name' => $vendor->vendor_name,
                'vendor_code' => $vendor->vendor_code,
                'phone' => $vendor->phone,
            ],
            'summary' => $vendor->getLedgerSummary(),
            'bills' => $bills,
            'bill_options' => $billOptions,
            'payments' => $payments,
        ]);
    }

    public function exportLedgerPdf(Request $request, int $id)
    {
        $companyId = $request->user()->company_id;
        $vendor = AmVendor::forCompany($companyId)->withTrashed()->findOrFail($id);

        $bills = $vendor->transactions()
            ->with('asset:id,asset_name,asset_code')
            ->orderByDesc('opened_on')
            ->orderByDesc('id')
            ->get();

        $payments = $vendor->payments()
            ->with(['bankAccount:id,bank_name,account_number', 'bankTransaction:id,balance_after'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('am.pdf.vendor-ledger', [
            'vendor' => $vendor,
            'summary' => $vendor->getLedgerSummary(),
            'bills' => $bills,
            'payments' => $payments,
            'paymentModes' => AmVendorPayment::MODES,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ]);

        $fileCode = $vendor->vendor_code
            ? preg_replace('/[^A-Za-z0-9_-]/', '_', $vendor->vendor_code)
            : $vendor->id;

        return $pdf->download('AM_Vendor_Ledger_' . $fileCode . '_' . date('Ymd_His') . '.pdf');
    }

    public function storePayment(Request $request, int $id): JsonResponse
    {
        $companyId = $request->user()->company_id;
        $vendor = AmVendor::forCompany($companyId)->findOrFail($id);

        $validated = $request->validate([
            'asset_transaction_id' => [
                'nullable',
                'integer',
                Rule::exists('am_asset_transactions', 'id')->where(
                    fn($q) => $q->where('company_id', $companyId)->where('vendor_id', $vendor->id)
                ),
            ],
            'bank_account_id' => [
                'nullable',
                'integer',
                Rule::exists('ba_company_accounts', 'id')->where(
                    fn($q) => $q->where('company_id', $companyId)->where('status', 1)
                ),
            ],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99', 'decimal:0,2'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'payment_mode' => ['required', Rule::in(array_keys(AmVendorPayment::MODES))],
            'reference_no' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $paymentMode = (int) $validated['payment_mode'];
        $amount = round((float) $validated['amount'], 2);
        $referenceNo = ! empty($validated['reference_no']) ? trim((string) $validated['reference_no']) : null;
        $notes = ! empty($validated['notes']) ? trim((string) $validated['notes']) : null;

        DB::transaction(function () use ($request, $companyId, $vendor, $validated, $paymentMode, $amount, $referenceNo, $notes): void {
            $bankTransactionId = null;
            $bankAccountId = ! empty($validated['bank_account_id']) ? (int)$validated['bank_account_id'] : null;

            if ($bankAccountId !== null) {
                /** @var BaCompanyAccount $bankAccount */
                $bankAccount = BaCompanyAccount::forCompany($companyId)
                    ->active()
                    ->lockForUpdate()
                    ->findOrFail($bankAccountId);

                $currentBalance = round((float)$bankAccount->current_balance, 2);
                $isOdAccount = (int)$bankAccount->account_type === BaCompanyAccount::TYPE_OD
                    || strtoupper((string) $bankAccount->account_type) === 'OD';

                if (! $isOdAccount && $currentBalance < $amount) {
                    throw ValidationException::withMessages([
                        'bank_account_id' => 'Insufficient balance in ' . $bankAccount->bank_name . ' (Available: ₹' . number_format($currentBalance, 2) . ').',
                    ]);
                }

                $newBalance = round($currentBalance - $amount, 2);
                $bankAccount->current_balance = $newBalance;
                $bankAccount->save();

                $modeLabel = AmVendorPayment::MODES[$paymentMode] ?? 'Bank Transfer';
                $modeCode = BaTransaction::resolvePaymentModeId($modeLabel);
                $txnNotes = $notes
                    ? $notes . ' — Vendor: ' . $vendor->vendor_name
                    : 'Vendor payment to ' . $vendor->vendor_name;

                $bankTxn = BaTransaction::create([
                    'company_id' => $companyId,
                    'bank_account_id' => $bankAccount->id,
                    'project_id' => null,
                    'type' => BaTransaction::TYPE_DEBIT,
                    'source_module' => BaTransaction::SOURCE_AM_VENDOR_PAYMENT,
                    'reference_id' => null,
                    'amount' => $amount,
                    'balance_after' => $newBalance,
                    'transaction_date' => $validated['payment_date'],
                    'payment_mode' => $modeCode,
                    'reference_no' => $referenceNo,
                    'notes' => $txnNotes,
                    'created_by' => $request->user()->id,
                ]);

                $bankTransactionId = $bankTxn->id;
            }

            $payment = AmVendorPayment::create([
                'company_id' => $companyId,
                'vendor_id' => $vendor->id,
                'asset_transaction_id' => ! empty($validated['asset_transaction_id'])
                    ? (int) $validated['asset_transaction_id']
                    : null,
                'bank_account_id' => $bankAccountId,
                'bank_transaction_id' => $bankTransactionId,
                'amount' => $amount,
                'payment_date' => $validated['payment_date'],
                'payment_mode' => $paymentMode,
                'reference_no' => $referenceNo,
                'notes' => $notes,
                'created_by' => $request->user()->id,
            ]);

            if ($bankTransactionId !== null) {
                BaTransaction::where('id', $bankTransactionId)->update(['reference_id' => $payment->id]);
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Payment recorded successfully.',
            'summary' => $vendor->fresh()->getLedgerSummary(),
        ]);
    }

    public function destroyPayment(Request $request, int $id, int $paymentId): JsonResponse
    {
        $companyId = $request->user()->company_id;
        $vendor = AmVendor::forCompany($companyId)->findOrFail($id);

        DB::transaction(function () use ($request, $companyId, $vendor, $paymentId): void {
            /** @var AmVendorPayment $payment */
            $payment = AmVendorPayment::forCompany($companyId)
                ->where('vendor_id', $vendor->id)
                ->lockForUpdate()
                ->findOrFail($paymentId);

            $amount = round((float)$payment->amount, 2);

            if ($payment->bank_account_id !== null) {
                /** @var BaCompanyAccount|null $bankAccount */
                $bankAccount = BaCompanyAccount::forCompany($companyId)
                    ->lockForUpdate()
                    ->find($payment->bank_account_id);

                if ($bankAccount) {
                    $restoredBalance = round((float) $bankAccount->current_balance + $amount, 2);
                    $bankAccount->current_balance = $restoredBalance;
                    $bankAccount->save();

                    $modeLabel = AmVendorPayment::MODES[(int)$payment->payment_mode] ?? 'Bank Transfer';
                    $modeCode = BaTransaction::resolvePaymentModeId($modeLabel);

                    BaTransaction::create([
                        'company_id' => $companyId,
                        'bank_account_id' => $bankAccount->id,
                        'project_id' => null,
                        'type' => BaTransaction::TYPE_CREDIT,
                        'source_module' => BaTransaction::SOURCE_AM_VENDOR_PAYMENT_REVERSAL,
                        'reference_id' => $payment->id,
                        'amount' => $amount,
                        'balance_after' => $restoredBalance,
                        'transaction_date' => today()->toDateString(),
                        'payment_mode' => $modeCode,
                        'reference_no' => $payment->reference_no,
                        'notes' => 'Reversal of vendor payment #' . $payment->id . ' (' . $vendor->vendor_name . ')',
                        'created_by' => $request->user()->id,
                    ]);
                }
            }

            $payment->delete();
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Payment reverted and bank balance restored.',
            'summary' => $vendor->fresh()->getLedgerSummary(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $validated = $request->validate([
            'vendor_name' => 'required|string|max:150',
            'vendor_code' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('am_vendors', 'vendor_code')
                    ->where(fn($q) => $q->where('company_id', $companyId)->whereNull('deleted_at')),
            ],
            'vendor_type' => ['required', Rule::in(array_keys(AmVendor::TYPE_LABELS))],
            'contact_person' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
            'status' => 'required|in:0,1',
        ]);

        AmVendor::create([
            ...$validated,
            'vendor_name' => trim($validated['vendor_name']),
            'vendor_code' => ! empty($validated['vendor_code']) ? Str::upper(trim($validated['vendor_code'])) : null,
            'company_id' => $companyId,
            'status' => (int) $validated['status'],
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Vendor added successfully.',
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = $request->user()->company_id;
        $vendor = AmVendor::forCompany($companyId)->findOrFail($id);

        $validated = $request->validate([
            'vendor_name' => 'required|string|max:150',
            'vendor_code' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('am_vendors', 'vendor_code')
                    ->where(fn($q) => $q->where('company_id', $companyId)->whereNull('deleted_at'))
                    ->ignore($vendor->id),
            ],
            'vendor_type' => ['required', Rule::in(array_keys(AmVendor::TYPE_LABELS))],
            'contact_person' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
            'status' => 'required|in:0,1',
        ]);

        $newStatus = (int)$validated['status'];
        if ($newStatus === 0 && (int)$vendor->status === 1) {
            $this->assertVendorCanBeDeactivated($vendor);
        }

        $vendor->update([
            ...$validated,
            'vendor_name' => trim($validated['vendor_name']),
            'vendor_code' => ! empty($validated['vendor_code']) ? Str::upper(trim($validated['vendor_code'])) : null,
            'status' => $newStatus,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Vendor updated successfully.',
        ]);
    }

    public function updateStatus(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $validated = $request->validate([
            'id' => ['required', 'integer', Rule::exists('am_vendors', 'id')->where(fn($q) => $q->where('company_id', $companyId))],
            'status' => 'required|in:0,1',
        ]);

        $vendor = AmVendor::forCompany($companyId)->findOrFail((int)$validated['id']);
        $newStatus = (int)$validated['status'];

        if ($newStatus === 0 && (int)$vendor->status === 1) {
            $this->assertVendorCanBeDeactivated($vendor);
        }

        $vendor->status = $newStatus;
        $vendor->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Vendor status updated.',
        ]);
    }

    /**
     * Block deactivation if vendor has unsettled balance (due or advance) or open repairs.
     */
    private function assertVendorCanBeDeactivated(AmVendor $vendor): void
    {
        $summary = $vendor->getLedgerSummary();
        $balanceDue = round((float) ($summary['balance_due'] ?? 0), 2);

        $openRepairsCount = $vendor->transactions()
            ->where('type', AmAssetTransaction::TYPE_REPAIR)
            ->whereNull('closed_on')
            ->count();

        if (abs($balanceDue) >= 0.01 || $openRepairsCount > 0) {
            $reasons = [];
            if ($balanceDue > 0) {
                $reasons[] = 'balance due of ₹' . number_format($balanceDue, 2) . ' is still pending';
            } elseif ($balanceDue < 0) {
                $reasons[] = 'advance credit of ₹' . number_format(abs($balanceDue), 2) . ' is still unsettled';
            }
            if ($openRepairsCount > 0) {
                $reasons[] = $openRepairsCount . ' open repair(s) are still pending';
            }

            throw ValidationException::withMessages([
                'status' => 'Cannot mark vendor inactive while ' . implode(' and ', $reasons) . '.',
            ]);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = $request->user()->company_id;

        $vendors = AmVendor::forCompany($companyId)
            ->when($request->filled('vendor_type'), fn($q) => $q->where('vendor_type', $request->string('vendor_type')->toString()))
            ->when($request->filled('status'), fn($q) => $q->where('status', (int) $request->input('status')))
            ->orderBy('vendor_name')
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('am.pdf.vendors', [
            'vendors' => $vendors,
            'typeLabels' => AmVendor::TYPE_LABELS,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ]);

        return $pdf->download('AM_Vendors_' . date('Ymd_His') . '.pdf');
    }
}
