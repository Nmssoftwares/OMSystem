<?php

namespace App\Http\Controllers\Pc;

use App\Http\Controllers\Controller;
use App\Models\BaCompanyAccount;
use App\Models\BaPaymentMode;
use App\Models\BaTransaction;
use App\Models\Company;
use App\Models\PettyCashTransaction;
use App\Models\PettyCashTransactionType;
use App\Models\PrPayroll;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PettyCashController extends Controller
{
    private function isMonthPayrollPaid(int $companyId, int $userId, ?string $dateStr): bool
    {
        if (empty($dateStr)) {
            return false;
        }

        try {
            $month = Carbon::parse($dateStr)->format('Y-m');
        } catch (\Throwable $e) {
            return false;
        }

        return PrPayroll::where('company_id', $companyId)
            ->where('user_id', $userId)
            ->where('payroll_month', $month)
            ->where('status', PrPayroll::STATUS_PAID)
            ->exists();
    }

    private static function resolveLedgerPaymentModeId(mixed $modeValue, int $fallbackId): int
    {
        if (is_numeric($modeValue)) {
            $intVal = (int) $modeValue;
            if (array_key_exists($intVal, BaTransaction::PAYMENT_MODES)) {
                return $intVal;
            }
        }

        if (is_string($modeValue) && trim($modeValue) !== '') {
            $flipped = array_flip(BaTransaction::PAYMENT_MODES);
            if (isset($flipped[trim($modeValue)])) {
                return (int) $flipped[trim($modeValue)];
            }

            $normalized = strtolower(trim($modeValue));
            foreach (BaTransaction::PAYMENT_MODES as $code => $label) {
                if (strtolower($label) === $normalized) {
                    return (int) $code;
                }
            }
        }

        return $fallbackId;
    }

    public static function getCashInHandBalance(int $companyId): float
    {
        $cashModeIds = collect(BaTransaction::PAYMENT_MODES)
            ->filter(fn($label) => stripos((string) $label, 'cash') !== false)
            ->keys()
            ->map(fn($k) => (int) $k)
            ->all();

        $cashInFromBank = (float) BaTransaction::forCompany($companyId)
            ->where('type', BaTransaction::TYPE_DEBIT)
            ->where('source_module', '!=', 'petty_cash') // <-- sirf ye 1 line add ki hai
            ->where(function ($q) use ($cashModeIds) {
                if (!empty($cashModeIds)) {
                    $q->whereIn('payment_mode', $cashModeIds)
                        ->orWhere('source_module', 'cash_withdrawal');
                } else {
                    $q->where('source_module', 'cash_withdrawal');
                }
            })
            ->sum('amount');

        $cashOutFromPc = (float) PettyCashTransaction::where('company_id', $companyId)
            ->where('payment_mode', 'cash')
            ->sum('amount');

        return round((float) BaCompanyAccount::forCompany($companyId)
        ->active()
        ->where('bank_name', 'like', '%cash%')
        ->sum('current_balance'), 2);
    }

    public function index(Request $request)
    {
        $data['title'] = 'Petty Cash - Labour Advances & Expenses';
        $data['cashInHandBalance'] = self::getCashInHandBalance((int) auth()->user()->company_id);

        return view('pc.view_transaction', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $transactions = PettyCashTransaction::with(['user', 'admin', 'transactionType', 'bankAccount'])
            ->where('company_id', $companyId)
            ->where('settled', 0);

        return DataTables::of($transactions)
            ->addColumn('worker_name', function ($row) {
                $name = $row->user ? trim($row->user->first_name . ' ' . ($row->user->last_name ?? '')) : 'General Expense';
                return '<div class="fw-bold text-dark">' . e($name) . '</div>';
            })
            ->addColumn('formatted_amount', function ($row) {
                return '<span class="fw-bold text-success">₹ ' . number_format($row->amount ?? 0, 0) . '</span>';
            })
            ->addColumn('type_badge', function ($row) {
                if ($row->transactionType) {
                    $badgeClass = $row->transactionType->is_deduct_from_salary ? 'bg-danger' : 'bg-primary';
                    return '<span class="badge ' . $badgeClass . '">' . e($row->transactionType->type_name) . '</span>';
                }
                return '<span class="badge bg-secondary">Other</span>';
            })
            ->addColumn('paid_from', function ($row) {
                if ($row->payment_mode === 'bank' && $row->bankAccount) {
                    return '<div class="fw-semibold text-dark">' . e($row->bankAccount->bank_name) . '</div>'
                        . '<div class="small text-muted">A/C: ' . e($row->bankAccount->account_number) . '</div>';
                }
                return '<span class="badge bg-light text-dark border">Cash</span>';
            })
            ->addColumn('formatted_date', function ($row) {
                return $row->transaction_date ? date('d-M-Y', strtotime($row->transaction_date)) : '-';
            })
            ->addColumn('given_by_admin', function ($row) {
                return $row->admin ? e($row->admin->first_name) : 'System';
            })
            ->addColumn('notes', function ($row) {
                return $row->notes
                    ? '<span class="small text-dark">' . e($row->notes) . '</span>'
                    : '<span class="text-muted small">-</span>';
            })
            ->addColumn('action', function ($row) {
                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<a href="' . route('pc.transactions.edit', $row->id) . '" class="btn btn-sm btn-outline-primary rounded-circle" title="Edit" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6" aria-hidden="true"></i></a>';
                $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteTxBtn" data-id="' . $row->id . '" title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6" aria-hidden="true"></i></button>';
                $html .= '</div>';
                return $html;
            })
            ->rawColumns(['worker_name', 'formatted_amount', 'type_badge', 'paid_from', 'formatted_date', 'given_by_admin', 'notes', 'action'])
            ->make(true);
    }

    public function history()
    {
        $companyId = (int) auth()->user()->company_id;
        $data['title'] = 'Petty Cash - Settled History';
        $data['cashInHandBalance'] = self::getCashInHandBalance($companyId);

        return view('pc.history_transaction', $data);
    }

    public function historyDatatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $transactions = PettyCashTransaction::with(['user', 'admin', 'transactionType', 'bankAccount'])
            ->where('company_id', $companyId)
            ->where('settled', 1);

        return DataTables::of($transactions)
            ->addColumn('worker_name', function ($row) {
                $name = $row->user ? trim($row->user->first_name . ' ' . ($row->user->last_name ?? '')) : 'General Expense';
                return '<div class="fw-bold text-dark">' . e($name) . '</div>';
            })
            ->addColumn('formatted_amount', function ($row) {
                return '<span class="fw-bold text-success">₹ ' . number_format($row->amount ?? 0, 0) . '</span>';
            })
            ->addColumn('type_badge', function ($row) {
                if ($row->transactionType) {
                    $badgeClass = $row->transactionType->is_deduct_from_salary ? 'bg-danger' : 'bg-primary';
                    return '<span class="badge ' . $badgeClass . '">' . e($row->transactionType->type_name) . '</span>';
                }
                return '<span class="badge bg-secondary">Other</span>';
            })
            ->addColumn('paid_from', function ($row) {
                if ($row->payment_mode === 'bank' && $row->bankAccount) {
                    return '<div class="fw-semibold text-dark">' . e($row->bankAccount->bank_name) . '</div>'
                        . '<div class="small text-muted">A/C: ' . e($row->bankAccount->account_number) . '</div>';
                }
                return '<span class="badge bg-light text-dark border">Cash</span>';
            })
            ->addColumn('formatted_date', function ($row) {
                return $row->transaction_date ? date('d-M-Y', strtotime($row->transaction_date)) : '-';
            })
            ->addColumn('given_by_admin', function ($row) {
                return $row->admin ? e($row->admin->first_name) : 'System';
            })
            ->addColumn('notes', function ($row) {
                return $row->notes
                    ? '<span class="small text-dark">' . e($row->notes) . '</span>'
                    : '<span class="text-muted small">-</span>';
            })
            ->rawColumns(['worker_name', 'formatted_amount', 'type_badge', 'paid_from', 'formatted_date', 'given_by_admin', 'notes'])
            ->make(true);
    }

    public function exportHistoryPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $transactions = PettyCashTransaction::with(['user', 'admin', 'transactionType', 'bankAccount'])
            ->where('company_id', $companyId)
            ->where('settled', 1)
            ->latest()
            ->get();

        $company = Company::find($companyId);

        $data = [
            'transactions' => $transactions,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png'
        ];

        $pdf = Pdf::loadView('pc.pdf.transactions_list', $data);
        return $pdf->download('Petty_Cash_History_' . date('Ymd_His') . '.pdf');
    }

    public function create()
    {
        $companyId = (int) auth()->user()->company_id;
        $data['title'] = 'Record Petty Cash / Advance';

        $data['workers'] = User::where('company_id', $companyId)
            ->where('role', 3)
            ->where('status', 1)
            ->get();

        $data['transactionTypes'] = PettyCashTransactionType::where('company_id', $companyId)
            ->where('status', 1)
            ->orderBy('type_name')
            ->get();

        $data['bankAccounts'] = BaCompanyAccount::with('paymentModes')
            ->forCompany($companyId)
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $data['availablePaymentModes'] = BaPaymentMode::AVAILABLE_MODES;
        $data['cashInHandBalance'] = self::getCashInHandBalance($companyId);

        return view('pc.add_transaction', $data);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'common_transaction_date'      => 'required|date',
            'entries'                      => 'required|array|min:1',
            'entries.*.user_id'            => 'required|integer|distinct|exists:users,id',
            'entries.*.transaction_type'   => 'required|integer|exists:petty_cash_transaction_types,id',
            'entries.*.payment_source'     => 'required|string',
            'entries.*.payment_mode'       => 'nullable',
            'entries.*.amount'             => 'required|numeric|min:1',
            'entries.*.notes'              => 'nullable|string|max:500',
        ], [
            'entries.*.user_id.distinct' => 'Duplicate worker selected in the form. Please select each worker only once.',
        ]);

        $companyId  = (int) auth()->user()->company_id;
        $commonDate = $request->common_transaction_date;

        $userIds = collect($request->entries)->pluck('user_id')->toArray();
        $existingEntry = PettyCashTransaction::with('user')
            ->where('company_id', $companyId)
            ->where('transaction_date', $commonDate)
            ->whereIn('user_id', $userIds)
            ->first();

        if ($existingEntry) {
            $workerName = $existingEntry->user
                ? trim($existingEntry->user->first_name . ' ' . ($existingEntry->user->last_name ?? ''))
                : 'Selected worker';

            return response()->json([
                'status'  => 'error',
                'message' => "{$workerName} already has a cash entry recorded for " . date('d-M-Y', strtotime($commonDate)) . "."
            ], 422);
        }

        $defaultBankModeId = array_key_first(BaTransaction::PAYMENT_MODES) ?? 1;

        DB::beginTransaction();
        try {
            $runningCashInHand = self::getCashInHandBalance($companyId);

            foreach ($request->entries as $entry) {
                $amount        = round((float) $entry['amount'], 2);
                $paymentSource = $entry['payment_source'];
                $isBank        = $paymentSource !== 'cash';
                $bankAccountId = $isBank ? (int) $paymentSource : null;

                if (!$isBank) {
                    if ($amount > $runningCashInHand) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => 'error',
                            'message' => 'Insufficient cash on hand. Available cash: ₹ ' . number_format($runningCashInHand, 2),
                        ], 422);
                    }
                    $runningCashInHand = round($runningCashInHand - $amount, 2);
                }

                $pcTx = PettyCashTransaction::create([
                    'company_id'       => $companyId,
                    'user_id'          => $entry['user_id'],
                    'amount'           => $amount,
                    'transaction_type' => $entry['transaction_type'],
                    'payment_mode'     => $isBank ? 'bank' : 'cash',
                    'bank_account_id'  => $bankAccountId,
                    'notes'            => $entry['notes'] ?? null,
                    'given_by'         => auth()->id(),
                    'transaction_date' => $commonDate,
                    'settled'          => 0,
                ]);

                if ($isBank) {
                    $account = BaCompanyAccount::with('paymentModes')
                        ->forCompany($companyId)
                        ->active()
                        ->lockForUpdate()
                        ->findOrFail($bankAccountId);

                    $currentBalance = round((float) $account->current_balance, 2);
                    if ($amount > $currentBalance) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => 'error',
                            'message' => "Insufficient balance in {$account->bank_name} ({$account->account_number}). Available: ₹ " . number_format($currentBalance, 2),
                        ], 422);
                    }

                    $configuredMode = $entry['payment_mode'] ?? $account->paymentModes->pluck('payment_mode')->first();
                    $ledgerModeId = self::resolveLedgerPaymentModeId($configuredMode, (int) $defaultBankModeId);

                    $newBalance = round($currentBalance - $amount, 2);
                    $account->update(['current_balance' => $newBalance]);

                    $worker = User::find($entry['user_id']);
                    $workerLabel = $worker ? trim($worker->first_name . ' ' . ($worker->last_name ?? '')) : 'Worker';
                    $ledgerNote = 'Petty cash paid to ' . $workerLabel . (!empty($entry['notes']) ? ' - ' . $entry['notes'] : '');

                    BaTransaction::create([
                        'company_id'       => $companyId,
                        'bank_account_id'  => $account->id,
                        'type'             => BaTransaction::TYPE_DEBIT,
                        'source_module'    => 'petty_cash',
                        'reference_id'     => $pcTx->id,
                        'amount'           => $amount,
                        'balance_after'    => $newBalance,
                        'transaction_date' => $commonDate,
                        'payment_mode'     => $ledgerModeId,
                        'reference_no'     => null,
                        'notes'            => $ledgerNote,
                        'created_by'       => auth()->id(),
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'All petty cash transactions recorded successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to record transactions: ' . $e->getMessage()
            ], 500);
        }
    }

    public function edit(int $id)
    {
        $companyId = (int) auth()->user()->company_id;
        $transaction = PettyCashTransaction::where('company_id', $companyId)->findOrFail($id);

        $data['title'] = 'Edit Petty Cash / Advance';
        $data['transaction'] = $transaction;

        $data['workers'] = User::where('company_id', $companyId)
            ->where('role', 3)
            ->where('status', 1)
            ->get();

        $data['transactionTypes'] = PettyCashTransactionType::where('company_id', $companyId)
            ->where(function ($q) use ($transaction) {
                $q->where('status', 1)
                    ->orWhere('id', $transaction->transaction_type);
            })
            ->orderBy('type_name')
            ->get();

        $data['bankAccounts'] = BaCompanyAccount::with('paymentModes')
            ->forCompany($companyId)
            ->where(function ($q) use ($transaction) {
                $q->where('status', 1)
                    ->orWhere('id', $transaction->bank_account_id);
            })
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $data['availablePaymentModes'] = BaPaymentMode::AVAILABLE_MODES;
        $data['cashInHandBalance'] = self::getCashInHandBalance($companyId);

        return view('pc.edit_transaction', $data);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'user_id'          => 'required|integer|exists:users,id',
            'amount'           => 'required|numeric|min:1',
            'transaction_type' => 'required|integer|exists:petty_cash_transaction_types,id',
            'payment_source'   => 'required|string',
            'payment_mode'     => 'nullable',
            'transaction_date' => 'required|date',
            'notes'            => 'nullable|string|max:500',
        ]);

        $companyId = (int) auth()->user()->company_id;
        $transaction = PettyCashTransaction::where('company_id', $companyId)->findOrFail($id);

        if (
            $this->isMonthPayrollPaid($companyId, (int) $transaction->user_id, (string) $transaction->transaction_date) ||
            $this->isMonthPayrollPaid($companyId, (int) $request->user_id, (string) $request->transaction_date)
        ) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot edit a petty cash entry for a month whose payroll is already Paid.',
            ], 422);
        }

        $defaultBankModeId = array_key_first(BaTransaction::PAYMENT_MODES) ?? 1;

        DB::beginTransaction();
        try {
            if ($transaction->payment_mode === 'bank' && $transaction->bank_account_id) {
                $oldAccount = BaCompanyAccount::forCompany($companyId)
                    ->lockForUpdate()
                    ->find($transaction->bank_account_id);

                if ($oldAccount) {
                    $oldAccount->update([
                        'current_balance' => round((float) $oldAccount->current_balance + (float) $transaction->amount, 2),
                    ]);
                }

                BaTransaction::forCompany($companyId)
                    ->where('source_module', 'petty_cash')
                    ->where('reference_id', $transaction->id)
                    ->delete();
            }

            $newAmount     = round((float) $request->amount, 2);
            $paymentSource = $request->payment_source;
            $isBank        = $paymentSource !== 'cash';
            $bankAccountId = $isBank ? (int) $paymentSource : null;

            if (!$isBank) {
                $currentCashInHand = self::getCashInHandBalance($companyId);
                if ($transaction->payment_mode === 'cash') {
                    $currentCashInHand = round($currentCashInHand + (float) $transaction->amount, 2);
                }

                if ($newAmount > $currentCashInHand) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Insufficient cash on hand. Available cash: ₹ ' . number_format($currentCashInHand, 2),
                    ], 422);
                }
            }

            if ($isBank) {
                $newAccount = BaCompanyAccount::with('paymentModes')
                    ->forCompany($companyId)
                    ->lockForUpdate()
                    ->findOrFail($bankAccountId);

                $currentBalance = round((float) $newAccount->current_balance, 2);
                if ($newAmount > $currentBalance) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Insufficient balance in {$newAccount->bank_name} ({$newAccount->account_number}). Available: ₹ " . number_format($currentBalance, 2),
                    ], 422);
                }

                $configuredMode = $request->input('payment_mode') ?? $newAccount->paymentModes->pluck('payment_mode')->first();
                $ledgerModeId = self::resolveLedgerPaymentModeId($configuredMode, (int) $defaultBankModeId);

                $updatedBalance = round($currentBalance - $newAmount, 2);
                $newAccount->update(['current_balance' => $updatedBalance]);

                $worker = User::find($request->user_id);
                $workerLabel = $worker ? trim($worker->first_name . ' ' . ($worker->last_name ?? '')) : 'Worker';
                $ledgerNote = 'Petty cash paid to ' . $workerLabel . (!empty($request->notes) ? ' - ' . $request->notes : '');

                BaTransaction::create([
                    'company_id'       => $companyId,
                    'bank_account_id'  => $newAccount->id,
                    'type'             => BaTransaction::TYPE_DEBIT,
                    'source_module'    => 'petty_cash',
                    'reference_id'     => $transaction->id,
                    'amount'           => $newAmount,
                    'balance_after'    => $updatedBalance,
                    'transaction_date' => $request->transaction_date,
                    'payment_mode'     => $ledgerModeId,
                    'reference_no'     => null,
                    'notes'            => $ledgerNote,
                    'created_by'       => auth()->id(),
                ]);
            }

            $transaction->update([
                'user_id'          => $request->user_id,
                'amount'           => $newAmount,
                'transaction_type' => $request->transaction_type,
                'payment_mode'     => $isBank ? 'bank' : 'cash',
                'bank_account_id'  => $bankAccountId,
                'notes'            => $request->notes,
                'transaction_date' => $request->transaction_date,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Petty cash transaction updated successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update transaction: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $transaction = PettyCashTransaction::where('company_id', $companyId)->findOrFail($id);

        if ($this->isMonthPayrollPaid($companyId, (int) $transaction->user_id, (string) $transaction->transaction_date)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot delete a petty cash entry for a month whose payroll is already Paid.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            if ($transaction->payment_mode === 'bank' && $transaction->bank_account_id) {
                $account = BaCompanyAccount::forCompany($companyId)
                    ->lockForUpdate()
                    ->find($transaction->bank_account_id);

                if ($account) {
                    $account->update([
                        'current_balance' => round((float) $account->current_balance + (float) $transaction->amount, 2),
                    ]);
                }

                BaTransaction::forCompany($companyId)
                    ->where('source_module', 'petty_cash')
                    ->where('reference_id', $transaction->id)
                    ->delete();
            }

            $transaction->delete();

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Cash entry deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete entry: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $transactions = PettyCashTransaction::with(['user', 'admin', 'transactionType', 'bankAccount'])
            ->where('company_id', $companyId)
            ->where('settled', 0)
            ->latest()
            ->get();

        $company = Company::find($companyId);

        $data = [
            'transactions' => $transactions,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png'
        ];

        $pdf = Pdf::loadView('pc.pdf.transactions_list', $data);
        return $pdf->download('Petty_Cash_Pending_' . date('Ymd_His') . '.pdf');
    }
}
