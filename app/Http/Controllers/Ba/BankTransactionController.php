<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use App\Models\BaCompanyAccount;
use App\Models\BaPaymentMode;
use App\Models\BaTransaction;
use App\Models\Company;
use App\Models\Project;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class BankTransactionController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $data['title'] = 'Bank Transactions / Ledger';
        $accounts = BaCompanyAccount::with('paymentModes')
            ->forCompany($companyId)
            ->active()
            ->orderBy('bank_name')
            ->get();

        $modeLabelToId = array_flip(BaTransaction::PAYMENT_MODES);

        $data['accounts'] = $accounts;
        $data['accountAllowedModes'] = $accounts->mapWithKeys(function ($acc) use ($modeLabelToId) {
            $ids = $acc->paymentModes
                ->pluck('payment_mode')
                ->map(function ($modeName) use ($modeLabelToId) {
                    if (is_numeric($modeName)) {
                        return (int) $modeName;
                    }
                    return $modeLabelToId[$modeName] ?? null;
                })
                ->filter()
                ->unique()
                ->values()
                ->all();

            return [(string) $acc->id => $ids];
        });

        $data['projects'] = Project::where('company_id', $companyId)
            ->orderBy('id', 'desc')
            ->get();
        $data['paymentModes'] = BaTransaction::PAYMENT_MODES;

        return view('ba.view_transactions', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $query = BaTransaction::with(['bankAccount', 'project', 'creator'])
            ->forCompany($companyId);

        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', (int)$request->bank_account_id);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', (int)$request->project_id);
        }

        if ($request->filled('type')) {
            $query->where('type', (int)$request->type);
        }

        return DataTables::of($query)
            ->addColumn('date_formatted', function ($row) {
                $dateStr = $row->transaction_date
                    ? $row->transaction_date->format('d-m-Y')
                    : '-';

                return '<span class="fw-medium text-dark">' . e($dateStr) . '</span>';
            })
            ->addColumn('account_info', function ($row) {
                if (!$row->bankAccount) {
                    return '<span class="text-muted">N/A</span>';
                }

                return '<div class="fw-semibold text-dark">' . e($row->bankAccount->bank_name) . '</div>'
                    . '<div class="small text-muted">A/C: ' . e($row->bankAccount->account_number) . '</div>';
            })
            ->addColumn('type_badge', function ($row) {
                $isCredit = (int)$row->type === BaTransaction::TYPE_CREDIT;

                if ($isCredit) {
                    return '<span class="badge bg-success">Credit (+)</span>';
                }

                return '<span class="badge bg-danger">Debit (-)</span>';
            })
            ->addColumn('amount_formatted', function ($row) {
                $isCredit = (int)$row->type === BaTransaction::TYPE_CREDIT;
                $sign = $isCredit ? '+' : '-';
                $cls = $isCredit ? 'text-success' : 'text-danger';

                return '<span class="fw-bold ' . $cls . '">' . $sign . ' ₹ ' . number_format((float) ($row->amount ?? 0), 2) . '</span>';
            })
            ->addColumn('balance_after_formatted', function ($row) {
                return '<span class="fw-semibold text-dark">₹ ' . number_format((float) ($row->balance_after ?? 0), 2) . '</span>';
            })
            ->addColumn('project_info', function ($row) {
                return $row->project
                    ? '<span class="badge bg-light text-dark border">' . e($row->project->name) . '</span>'
                    : '<span class="text-muted small">-</span>';
            })
            ->addColumn('details_info', function ($row) {
                $parts = [];
                $modeLabel = $row->payment_mode ? (BaTransaction::PAYMENT_MODES[(int) $row->payment_mode] ?? null) : null;
                if ($modeLabel) {
                    $parts[] = 'Mode: ' . e($modeLabel);
                }
                if ($row->reference_no) {
                    $parts[] = 'Ref: ' . e($row->reference_no);
                }
                if ($row->source_module) {
                    $parts[] = 'Source: ' . e($row->source_module);
                }

                $line1 = count($parts) ? '<div class="small text-muted">' . implode(' | ', $parts) . '</div>' : '';
                $line2 = $row->notes ? '<div class="small text-dark">' . e($row->notes) . '</div>' : '';

                return ($line1 . $line2) ?: '<span class="text-muted small">-</span>';
            })
            ->addColumn('action', function ($row) {
                $isLocked = in_array($row->source_module, BaTransaction::LOCKED_SOURCE_MODULES, true);

                if ($isLocked) {
                    return '<span class="badge bg-light text-muted border" title="Protected system entry">System</span>';
                }

                return '<div class="d-flex align-items-center justify-content-center">'
                    . '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteTransactionBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-trash fs-6" aria-hidden="true"></i></button>'
                    . '</div>';
            })
            ->rawColumns(['date_formatted', 'account_info', 'type_badge', 'amount_formatted', 'balance_after_formatted', 'project_info', 'details_info', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'bank_account_id' => [
                'required',
                'integer',
                Rule::exists('ba_company_accounts', 'id')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId);
                }),
            ],
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId);
                }),
            ],
            'type' => ['required', 'integer', Rule::in([
                BaTransaction::TYPE_CREDIT,
                BaTransaction::TYPE_DEBIT,
            ])],
            'amount'           => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'payment_mode'     => ['required', 'integer', Rule::in(array_keys(BaTransaction::PAYMENT_MODES))],
            'reference_no'     => 'nullable|string|max:100',
            'notes'            => 'nullable|string|max:1000',
        ], [
            'payment_mode.required' => 'Please select a payment mode.',
        ]);

        DB::beginTransaction();
        try {
            $account = BaCompanyAccount::with('paymentModes')
                ->forCompany($companyId)
                ->where('id', (int) $validated['bank_account_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $account->status !== 1) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Cannot record transaction on an inactive bank account.',
                ], 422);
            }

            $selectedPaymentMode = (int)$validated['payment_mode'];
            if ($account->paymentModes->isNotEmpty()) {
                $modeLabelToId = array_flip(BaTransaction::PAYMENT_MODES);
                $allowedIds = $account->paymentModes
                    ->pluck('payment_mode')
                    ->map(function ($modeName) use ($modeLabelToId) {
                        if (is_numeric($modeName)) {
                            return (int) $modeName;
                        }
                        return $modeLabelToId[$modeName] ?? null;
                    })
                    ->filter()
                    ->all();

                if (!in_array($selectedPaymentMode, $allowedIds, true)) {
                    DB::rollBack();

                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Selected payment mode is not allowed for this bank account.',
                    ], 422);
                }
            }

            $type = (int)$validated['type'];
            $amount = round((float)$validated['amount'], 2);
            $currentBalance = round((float)$account->current_balance, 2);

            if ($type === BaTransaction::TYPE_CREDIT) {
                $newBalance = round($currentBalance + $amount, 2);
            } else {
                if ($amount > $currentBalance) {
                    DB::rollBack();

                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Insufficient account balance. Available balance is ₹ ' . number_format($currentBalance, 2) . '.',
                    ], 422);
                }
                $newBalance = round($currentBalance - $amount, 2);
            }

            $account->update([
                'current_balance' => $newBalance,
            ]);

            BaTransaction::create([
                'company_id'       => $companyId,
                'bank_account_id'  => $account->id,
                'project_id'       => !empty($validated['project_id']) ? (int)$validated['project_id'] : null,
                'type'             => $type,
                'source_module'    => BaTransaction::SOURCE_MANUAL,
                'reference_id'     => null,
                'amount'           => $amount,
                'balance_after'    => $newBalance,
                'transaction_date' => $validated['transaction_date'],
                'payment_mode'     => $selectedPaymentMode,
                'reference_no'     => !empty($validated['reference_no']) ? trim($validated['reference_no']) : null,
                'notes'            => !empty($validated['notes']) ? trim($validated['notes']) : null,
                'created_by'       => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Transaction recorded successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to record transaction.',
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        DB::beginTransaction();
        try {
            $transaction = BaTransaction::forCompany($companyId)
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($transaction->source_module, BaTransaction::LOCKED_SOURCE_MODULES, true)) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Opening, vendor payment, and reversal entries cannot be deleted directly from the bank ledger.',
                ], 422);
            }

            $account = BaCompanyAccount::forCompany($companyId)
                ->where('id', $transaction->bank_account_id)
                ->lockForUpdate()
                ->firstOrFail();

            $amount = round((float)$transaction->amount, 2);
            $currentBalance = round((float)$account->current_balance, 2);

            if ((int) $transaction->type === BaTransaction::TYPE_CREDIT) {
                if ($amount > $currentBalance) {
                    DB::rollBack();

                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Cannot delete credit transaction because current balance is lower than the transaction amount.',
                    ], 422);
                }
                $newBalance = round($currentBalance - $amount, 2);
            } else {
                $newBalance = round($currentBalance + $amount, 2);
            }

            $account->update([
                'current_balance' => $newBalance,
            ]);

            $transaction->delete();

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Transaction deleted and account balance adjusted.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete transaction.',
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = BaTransaction::with(['bankAccount', 'project'])
            ->forCompany($companyId);

        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', (int)$request->bank_account_id);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', (int)$request->project_id);
        }

        if ($request->filled('type')) {
            $query->where('type', (int)$request->type);
        }

        $transactions = $query->orderByDesc('transaction_date')->orderByDesc('id')->get();
        $company = Company::find($companyId);

        $data = [
            'transactions' => $transactions,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = Pdf::loadView('ba.pdf.transactions_list', $data);

        return $pdf->download('Bank_Transactions_' . date('Ymd_His') . '.pdf');
    }
}
