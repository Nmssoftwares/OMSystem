<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Project;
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

        $data['title'] = 'BA - Bank Ledger & Transactions';
        $data['accounts'] = BankAccount::where('company_id', $companyId)
            ->where('status', 1)
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();
        $data['projects'] = Project::where('company_id', $companyId)
            ->orderBy('project_name')
            ->get();
        $data['selectedAccountId'] = $request->get('account_id');

        return view('ba.view_transactions', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $query = BankTransaction::with(['bankAccount', 'project', 'creator'])
            ->where('company_id', $companyId);

        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', $request->bank_account_id);
        }

        if ($request->filled('project_id')) {
            if ($request->project_id === 'none') {
                $query->whereNull('project_id');
            } else {
                $query->where('project_id', (int) $request->project_id);
            }
        }

        if ($request->filled('type') && in_array($request->type, ['credit', 'debit'])) {
            $query->where('type', $request->type);
        }

        return DataTables::of($query->latest('transaction_date')->latest('id'))
            ->addColumn('account_name', function ($row) {
                if (!$row->bankAccount) {
                    return '-';
                }
                return '<div class="fw-bold text-dark">' . e($row->bankAccount->bank_name) . '</div>'
                    . '<div class="small text-muted">A/C: ' . e($row->bankAccount->account_number) . '</div>';
            })
            ->addColumn('project_name', function ($row) {
                return $row->project
                    ? '<span class="badge bg-secondary-subtle text-dark border">' . e($row->project->project_name) . '</span>'
                    : '<span class="text-muted">-</span>';
            })
            ->addColumn('type_badge', function ($row) {
                if ($row->type === 'credit') {
                    return '<span class="badge bg-success">Credit (+)</span>';
                }
                return '<span class="badge bg-danger">Debit (-)</span>';
            })
            ->addColumn('formatted_amount', function ($row) {
                $color = $row->type === 'credit' ? 'text-success' : 'text-danger';
                $sign  = $row->type === 'credit' ? '+' : '-';
                return '<span class="fw-bold ' . $color . '">' . $sign . ' ₹ ' . number_format($row->amount ?? 0, 2) . '</span>';
            })
            ->addColumn('formatted_balance_after', function ($row) {
                return '<span class="fw-semibold text-dark">₹ ' . number_format($row->balance_after ?? 0, 2) . '</span>';
            })
            ->addColumn('formatted_date', function ($row) {
                return $row->transaction_date ? $row->transaction_date->format('d-m-Y') : '-';
            })
            ->addColumn('mode_ref', function ($row) {
                $mode = $row->payment_mode ? '<span class="fw-semibold text-dark">' . e($row->payment_mode) . '</span>' : '-';
                $ref  = $row->reference_no ? '<div class="small text-muted">Ref: ' . e($row->reference_no) . '</div>' : '';
                return $mode . $ref;
            })
            ->addColumn('action', function ($row) {
                if ($row->source_module === 'opening') {
                    return '<span class="text-muted small">Opening</span>';
                }

                return '<div class="d-flex justify-content-center">'
                    . '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteTxBtn" data-id="' . $row->id . '" title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6"></i></button>'
                    . '</div>';
            })
            ->rawColumns(['account_name', 'project_name', 'type_badge', 'formatted_amount', 'formatted_balance_after', 'mode_ref', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'bank_account_id'  => 'required|integer|exists:bank_accounts,id',
            'project_id'       => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId);
                }),
            ],
            'type'             => 'required|in:credit,debit',
            'amount'           => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'payment_mode'     => 'nullable|string|max:50',
            'reference_no'     => 'nullable|string|max:100',
            'notes'            => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $account = BankAccount::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($validated['bank_account_id']);

            $amount = (float) $validated['amount'];
            $currentBalance = (float) $account->current_balance;
            $projectId = !empty($validated['project_id']) ? (int) $validated['project_id'] : null;

            if ($validated['type'] === 'credit') {
                $newBalance = $currentBalance + $amount;
            } else {
                if ($amount > $currentBalance) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Insufficient bank balance. Available balance is ₹ ' . number_format($currentBalance, 2),
                    ], 422);
                }
                $newBalance = $currentBalance - $amount;
            }

            $account->update([
                'current_balance' => $newBalance,
            ]);

            BankTransaction::create([
                'company_id'       => $companyId,
                'bank_account_id'  => $account->id,
                'project_id'       => $projectId,
                'type'             => $validated['type'],
                'source_module'    => 'manual',
                'reference_id'     => null,
                'amount'           => $amount,
                'balance_after'    => $newBalance,
                'transaction_date' => $validated['transaction_date'],
                'payment_mode'     => $validated['payment_mode'] ?? null,
                'reference_no'     => $validated['reference_no'] ?? null,
                'notes'            => $validated['notes'] ?? null,
                'created_by'       => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Bank transaction recorded successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to record transaction: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        DB::beginTransaction();
        try {
            $tx = BankTransaction::where('company_id', $companyId)->findOrFail($id);

            if ($tx->source_module === 'opening') {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Opening balance entry cannot be deleted directly.',
                ], 422);
            }

            $account = BankAccount::where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($tx->bank_account_id);

            $currentBalance = (float) $account->current_balance;
            $amount = (float) $tx->amount;

            if ($tx->type === 'credit') {
                $revertedBalance = $currentBalance - $amount;
            } else {
                $revertedBalance = $currentBalance + $amount;
            }

            $account->update([
                'current_balance' => $revertedBalance,
            ]);

            $tx->delete();

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Transaction deleted and bank balance adjusted.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete transaction: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = BankTransaction::with(['bankAccount', 'project', 'creator'])
            ->where('company_id', $companyId);

        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', $request->bank_account_id);
        }

        if ($request->filled('project_id')) {
            if ($request->project_id === 'none') {
                $query->whereNull('project_id');
            } else {
                $query->where('project_id', (int) $request->project_id);
            }
        }

        if ($request->filled('type') && in_array($request->type, ['credit', 'debit'])) {
            $query->where('type', $request->type);
        }

        $transactions = $query->latest('transaction_date')->latest('id')->get();
        $company = \App\Models\Company::find($companyId);

        $data = [
            'transactions' => $transactions,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('ba.pdf.transactions_list', $data);
        return $pdf->download('Bank_Transactions_' . date('Ymd_His') . '.pdf');
    }
}
