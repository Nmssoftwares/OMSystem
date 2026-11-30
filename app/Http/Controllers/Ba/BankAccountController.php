<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class BankAccountController extends Controller
{
    public function index(Request $request)
    {
        $data['title'] = 'Bank Accounts - Manage Accounts';
        return view('ba.view_accounts', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $accounts = BankAccount::where('company_id', $companyId);

        return DataTables::of($accounts)
            ->addColumn('bank_details', function ($row) {
                $defaultBadge = $row->is_default
                    ? ' <span class="badge bg-info text-dark ms-1">Default</span>'
                    : '';
                $branch = $row->branch_name ? '<div class="text-muted small">Branch: ' . e($row->branch_name) . '</div>' : '';
                return '<div class="fw-bold text-dark">' . e($row->bank_name) . $defaultBadge . '</div>' . $branch;
            })
            ->addColumn('account_info', function ($row) {
                $holder = '<div class="fw-semibold text-dark">' . e($row->account_holder_name) . '</div>';
                $accNo  = '<div class="small text-muted">A/C: <span class="fw-medium text-dark">' . e($row->account_number) . '</span></div>';
                $meta   = [];
                if ($row->account_type) {
                    $meta[] = e($row->account_type);
                }
                if ($row->ifsc_code) {
                    $meta[] = 'IFSC: ' . e($row->ifsc_code);
                }
                $metaLine = count($meta) ? '<div class="small text-muted">' . implode(' | ', $meta) . '</div>' : '';
                return $holder . $accNo . $metaLine;
            })
            ->addColumn('opening_bal_formatted', function ($row) {
                return '<span class="text-secondary fw-semibold">₹ ' . number_format($row->opening_balance ?? 0, 2) . '</span>';
            })
            ->addColumn('current_bal_formatted', function ($row) {
                return '<span class="fw-bold text-success">₹ ' . number_format($row->current_balance ?? 0, 2) . '</span>';
            })
            ->addColumn('status_badge', function ($row) {
                return $row->status == 1
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-secondary">Inactive</span>';
            })
            ->addColumn('action', function ($row) {
                $html  = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editAccountBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-bank_name="' . e($row->bank_name) . '" '
                    . 'data-account_holder_name="' . e($row->account_holder_name) . '" '
                    . 'data-account_number="' . e($row->account_number) . '" '
                    . 'data-ifsc_code="' . e($row->ifsc_code) . '" '
                    . 'data-branch_name="' . e($row->branch_name) . '" '
                    . 'data-account_type="' . e($row->account_type) . '" '
                    . 'data-is_default="' . ($row->is_default ? 1 : 0) . '" '
                    . 'data-status="' . $row->status . '" '
                    . 'data-notes="' . e($row->notes) . '" '
                    . 'title="Edit" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6"></i></button>';
                $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteAccountBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6"></i></button>';
                $html .= '</div>';
                return $html;
            })
            ->rawColumns(['bank_details', 'account_info', 'opening_bal_formatted', 'current_bal_formatted', 'status_badge', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'bank_name'            => 'required|string|max:150',
            'account_holder_name'  => 'required|string|max:150',
            'account_number'       => [
                'required',
                'string',
                'max:50',
                Rule::unique('bank_accounts', 'account_number')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId);
                }),
            ],
            'ifsc_code'            => 'nullable|string|max:30',
            'branch_name'          => 'nullable|string|max:150',
            'account_type'         => 'nullable|string|max:50',
            'opening_balance'      => 'nullable|numeric|min:0',
            'is_default'           => 'nullable|boolean',
            'status'               => 'nullable|integer|in:0,1',
            'notes'                => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $isDefault = $request->boolean('is_default');
            $status = $request->has('status') ? (int) $request->status : 1;
            $openingBalance = (float) ($validated['opening_balance'] ?? 0);

            if ($isDefault) {
                BankAccount::where('company_id', $companyId)->update(['is_default' => false]);
            }

            $account = BankAccount::create([
                'company_id'          => $companyId,
                'bank_name'           => $validated['bank_name'],
                'account_holder_name' => $validated['account_holder_name'],
                'account_number'      => $validated['account_number'],
                'ifsc_code'           => $validated['ifsc_code'] ?? null,
                'branch_name'         => $validated['branch_name'] ?? null,
                'account_type'        => $validated['account_type'] ?? null,
                'opening_balance'     => $openingBalance,
                'current_balance'     => $openingBalance,
                'is_default'          => $isDefault,
                'status'              => $status,
                'notes'               => $validated['notes'] ?? null,
            ]);

            if ($openingBalance > 0) {
                BankTransaction::create([
                    'company_id'       => $companyId,
                    'bank_account_id'  => $account->id,
                    'type'             => 'credit',
                    'source_module'    => 'opening',
                    'reference_id'     => $account->id,
                    'amount'           => $openingBalance,
                    'balance_after'    => $openingBalance,
                    'transaction_date' => now()->toDateString(),
                    'payment_mode'     => 'Opening',
                    'reference_no'     => null,
                    'notes'            => 'Opening balance entry',
                    'created_by'       => auth()->id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Bank account added successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to add bank account: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $account = BankAccount::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'bank_name'            => 'required|string|max:150',
            'account_holder_name'  => 'required|string|max:150',
            'account_number'       => [
                'required',
                'string',
                'max:50',
                Rule::unique('bank_accounts', 'account_number')
                    ->where(function ($query) use ($companyId) {
                        return $query->where('company_id', $companyId);
                    })
                    ->ignore($account->id),
            ],
            'ifsc_code'            => 'nullable|string|max:30',
            'branch_name'          => 'nullable|string|max:150',
            'account_type'         => 'nullable|string|max:50',
            'is_default'           => 'nullable|boolean',
            'status'               => 'required|integer|in:0,1',
            'notes'                => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $isDefault = $request->boolean('is_default');

            if ($isDefault) {
                BankAccount::where('company_id', $companyId)
                    ->where('id', '!=', $account->id)
                    ->update(['is_default' => false]);
            }

            $account->update([
                'bank_name'           => $validated['bank_name'],
                'account_holder_name' => $validated['account_holder_name'],
                'account_number'      => $validated['account_number'],
                'ifsc_code'           => $validated['ifsc_code'] ?? null,
                'branch_name'         => $validated['branch_name'] ?? null,
                'account_type'        => $validated['account_type'] ?? null,
                'is_default'          => $isDefault,
                'status'              => (int) $validated['status'],
                'notes'               => $validated['notes'] ?? null,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Bank account updated successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update bank account: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $account = BankAccount::where('company_id', $companyId)->findOrFail($id);

        try {
            $account->delete();

            return response()->json([
                'status'  => 'success',
                'message' => 'Bank account deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete bank account: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $accounts = BankAccount::where('company_id', $companyId)->latest()->get();
        $company = \App\Models\Company::find($companyId);

        $data = [
            'accounts'     => $accounts,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('ba.pdf.accounts_list', $data);
        return $pdf->download('Bank_Accounts_' . date('Ymd_His') . '.pdf');
    }
}
