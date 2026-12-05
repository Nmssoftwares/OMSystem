<?php

namespace App\Http\Controllers\Pc;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\BankTransaction;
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

    /**
     * Calculate live Cash-in-Hand (Galla) balance for a company:
     * Bank debit entries with payment_mode = 'Cash' (or source_module = 'cash_withdrawal')
     * minus Petty Cash entries paid via 'cash'.
     */
    public static function getCashInHandBalance(int $companyId): float
    {
        $cashInFromBank = (float) BankTransaction::where('company_id', $companyId)
            ->where('type', 'debit')
            ->where(function ($q) {
                $q->where('payment_mode', 'Cash')
                    ->orWhere('source_module', 'cash_withdrawal');
            })
            ->sum('amount');

        $cashOutFromPc = (float) PettyCashTransaction::where('company_id', $companyId)
            ->where('payment_mode', 'cash')
            ->sum('amount');

        return round($cashInFromBank - $cashOutFromPc, 2);
    }

    public function index(Request $request)
    {
        $data['title'] = 'Petty Cash - Labour Advances & Kharcha';
        $data['cashInHandBalance'] = self::getCashInHandBalance((int) auth()->user()->company_id);
        return view('pc.view_transaction', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $transactions = PettyCashTransaction::with(['user', 'admin', 'transactionType', 'bankAccount'])
            ->where('company_id', $companyId);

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
            ->addColumn('action', function ($row) {
                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<a href="' . route('pc.transactions.edit', $row->id) . '" class="btn btn-sm btn-outline-primary rounded-circle" title="Edit" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6"></i></a>';
                $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteTxBtn" data-id="' . $row->id . '" title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6"></i></button>';
                $html .= '</div>';
                return $html;
            })
            ->rawColumns(['worker_name', 'formatted_amount', 'type_badge', 'paid_from', 'formatted_date', 'given_by_admin', 'action'])
            ->make(true);
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $data['title'] = 'Record Petty Cash / Advance';

        $data['workers'] = User::where('company_id', $companyId)
            ->where('role', 3)
            ->where('status', 1)
            ->get();

        $data['transactionTypes'] = PettyCashTransactionType::where('company_id', $companyId)
            ->where('status', 1)
            ->orderBy('type_name')
            ->get();

        $data['bankAccounts'] = BankAccount::where('company_id', $companyId)
            ->where('status', 1)
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $data['cashInHandBalance'] = self::getCashInHandBalance((int) $companyId);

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
            'entries.*.amount'             => 'required|numeric|min:1',
            'entries.*.notes'              => 'nullable|string|max:500',
        ], [
            'entries.*.user_id.distinct' => 'Duplicate worker selected in the form. Please select each worker only once.',
        ]);

        $companyId  = auth()->user()->company_id;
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

        DB::beginTransaction();
        try {
            // Lock cash-in-hand related rows for consistent cash balance check across batch entries
            $runningCashInHand = self::getCashInHandBalance((int) $companyId);

            foreach ($request->entries as $entry) {
                $amount        = (float) $entry['amount'];
                $paymentSource = $entry['payment_source'];
                $isBank        = $paymentSource !== 'cash';
                $bankAccountId = $isBank ? (int) $paymentSource : null;

                if (!$isBank) {
                    if ($amount > $runningCashInHand) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => 'error',
                            'message' => 'Insufficient Cash in Hand (Galla). Available cash: ₹ ' . number_format($runningCashInHand, 2),
                        ], 422);
                    }
                    $runningCashInHand -= $amount;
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
                ]);

                if ($isBank) {
                    $account = BankAccount::where('company_id', $companyId)
                        ->where('status', 1)
                        ->lockForUpdate()
                        ->findOrFail($bankAccountId);

                    $currentBalance = (float) $account->current_balance;
                    if ($amount > $currentBalance) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => 'error',
                            'message' => "Insufficient balance in {$account->bank_name} ({$account->account_number}). Available: ₹ " . number_format($currentBalance, 2),
                        ], 422);
                    }

                    $newBalance = $currentBalance - $amount;
                    $account->update(['current_balance' => $newBalance]);

                    $worker = User::find($entry['user_id']);
                    $workerLabel = $worker ? trim($worker->first_name . ' ' . ($worker->last_name ?? '')) : 'Worker';
                    $ledgerNote = 'Petty cash paid to ' . $workerLabel . (!empty($entry['notes']) ? ' - ' . $entry['notes'] : '');

                    BankTransaction::create([
                        'company_id'       => $companyId,
                        'bank_account_id'  => $account->id,
                        'type'             => 'debit',
                        'source_module'    => 'petty_cash',
                        'reference_id'     => $pcTx->id,
                        'amount'           => $amount,
                        'balance_after'    => $newBalance,
                        'transaction_date' => $commonDate,
                        'payment_mode'     => 'Bank Transfer',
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
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to record transactions: ' . $e->getMessage()
            ], 500);
        }
    }

    public function edit(int $id)
    {
        $companyId = auth()->user()->company_id;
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

        $data['bankAccounts'] = BankAccount::where('company_id', $companyId)
            ->where(function ($q) use ($transaction) {
                $q->where('status', 1)
                    ->orWhere('id', $transaction->bank_account_id);
            })
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $data['cashInHandBalance'] = self::getCashInHandBalance((int) $companyId);

        return view('pc.edit_transaction', $data);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'user_id'          => 'required|integer|exists:users,id',
            'amount'           => 'required|numeric|min:1',
            'transaction_type' => 'required|integer|exists:petty_cash_transaction_types,id',
            'payment_source'   => 'required|string',
            'transaction_date' => 'required|date',
            'notes'            => 'nullable|string|max:500',
        ]);

        $companyId = auth()->user()->company_id;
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

        DB::beginTransaction();
        try {
            // 1. Revert previous bank deduction if any
            if ($transaction->payment_mode === 'bank' && $transaction->bank_account_id) {
                $oldAccount = BankAccount::where('company_id', $companyId)
                    ->lockForUpdate()
                    ->find($transaction->bank_account_id);

                if ($oldAccount) {
                    $oldAccount->update([
                        'current_balance' => (float) $oldAccount->current_balance + (float) $transaction->amount,
                    ]);
                }

                BankTransaction::where('company_id', $companyId)
                    ->where('source_module', 'petty_cash')
                    ->where('reference_id', $transaction->id)
                    ->delete();
            }

            // 2. Apply new payment source
            $newAmount     = (float) $request->amount;
            $paymentSource = $request->payment_source;
            $isBank        = $paymentSource !== 'cash';
            $bankAccountId = $isBank ? (int) $paymentSource : null;

            if (!$isBank) {
                $currentCashInHand = self::getCashInHandBalance((int) $companyId);
                if ($transaction->payment_mode === 'cash') {
                    $currentCashInHand += (float) $transaction->amount;
                }

                if ($newAmount > $currentCashInHand) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Insufficient Cash in Hand (Galla). Available cash: ₹ ' . number_format($currentCashInHand, 2),
                    ], 422);
                }
            }

            if ($isBank) {
                $newAccount = BankAccount::where('company_id', $companyId)
                    ->lockForUpdate()
                    ->findOrFail($bankAccountId);

                $currentBalance = (float) $newAccount->current_balance;
                if ($newAmount > $currentBalance) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Insufficient balance in {$newAccount->bank_name} ({$newAccount->account_number}). Available: ₹ " . number_format($currentBalance, 2),
                    ], 422);
                }

                $updatedBalance = $currentBalance - $newAmount;
                $newAccount->update(['current_balance' => $updatedBalance]);

                $worker = User::find($request->user_id);
                $workerLabel = $worker ? trim($worker->first_name . ' ' . ($worker->last_name ?? '')) : 'Worker';
                $ledgerNote = 'Petty cash paid to ' . $workerLabel . (!empty($request->notes) ? ' - ' . $request->notes : '');

                BankTransaction::create([
                    'company_id'       => $companyId,
                    'bank_account_id'  => $newAccount->id,
                    'type'             => 'debit',
                    'source_module'    => 'petty_cash',
                    'reference_id'     => $transaction->id,
                    'amount'           => $newAmount,
                    'balance_after'    => $updatedBalance,
                    'transaction_date' => $request->transaction_date,
                    'payment_mode'     => 'Bank Transfer',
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
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update transaction: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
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
                $account = BankAccount::where('company_id', $companyId)
                    ->lockForUpdate()
                    ->find($transaction->bank_account_id);

                if ($account) {
                    $account->update([
                        'current_balance' => (float) $account->current_balance + (float) $transaction->amount,
                    ]);
                }

                BankTransaction::where('company_id', $companyId)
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
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete entry: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $transactions = PettyCashTransaction::with(['user', 'admin', 'transactionType', 'bankAccount'])
            ->where('company_id', $companyId)
            ->latest()
            ->get();

        $company = Company::find($companyId);

        $data = [
            'transactions' => $transactions,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png'
        ];

        $pdf = Pdf::loadView('pc.pdf.transactions_list', $data);
        return $pdf->download('Petty_Cash_' . date('Ymd_His') . '.pdf');
    }
}
