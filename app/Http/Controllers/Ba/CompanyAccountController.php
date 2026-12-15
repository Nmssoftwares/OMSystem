<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use App\Models\BaCompanyAccount;
use App\Models\BaTransaction;
use App\Models\Company;
use App\Models\MasterBank;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class CompanyAccountController extends Controller
{
    private const IFSC_REGEX = '/^[A-Z]{4}0[A-Z0-9]{6}$/';

    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $data['title'] = 'Bank Accounts - Manage Accounts';
        $data['masterBanks'] = MasterBank::where('is_active', true)
            ->where(function ($q) use ($companyId) {
                $q->where('company_id', MasterBank::GLOBAL_COMPANY_ID)
                    ->orWhere('company_id', $companyId);
            })
            ->orderBy('name', 'asc')
            ->get();

        return view('ba.view_company_accounts', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $accounts = BaCompanyAccount::forCompany($companyId);

        return DataTables::of($accounts)
            ->addColumn('bank_details', function ($row) {
                $defaultBadge = $row->is_default
                    ? ' <span class="badge bg-info text-dark ms-1">Default</span>'
                    : '';
                $branch = $row->branch_name
                    ? '<div class="text-muted small">Branch: ' . e($row->branch_name) . '</div>'
                    : '';

                return '<div class="fw-bold text-dark">' . e($row->bank_name) . $defaultBadge . '</div>' . $branch;
            })
            ->addColumn('account_info', function ($row) {
                $holder = '<div class="fw-semibold text-dark">' . e($row->account_holder_name) . '</div>';
                $accNo = '<div class="small text-muted">A/C: <span class="fw-medium text-dark">' . e($row->account_number) . '</span></div>';
                $meta = [];
                $typeLabel = BaCompanyAccount::ACCOUNT_TYPES[(int) $row->account_type] ?? null;
                if ($typeLabel) {
                    $meta[] = e($typeLabel);
                }
                if ($row->ifsc_code) {
                    $meta[] = 'IFSC: ' . e($row->ifsc_code);
                }
                $metaLine = count($meta) ? '<div class="small text-muted">' . implode(' | ', $meta) . '</div>' : '';

                return $holder . $accNo . $metaLine;
            })
            ->addColumn('opening_bal_formatted', function ($row) {
                return '<span class="text-secondary fw-semibold">₹ ' . number_format((float) ($row->opening_balance ?? 0), 2) . '</span>';
            })
            ->addColumn('current_bal_formatted', function ($row) {
                return '<span class="fw-bold text-success">₹ ' . number_format((float) ($row->current_balance ?? 0), 2) . '</span>';
            })
            ->addColumn('status_badge', function ($row) {
                return (int) $row->status === 1
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-secondary">Inactive</span>';
            })
            ->addColumn('action', function ($row) {
                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editAccountBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-bank_name="' . e($row->bank_name) . '" '
                    . 'data-account_holder_name="' . e($row->account_holder_name) . '" '
                    . 'data-account_number="' . e($row->account_number) . '" '
                    . 'data-ifsc_code="' . e($row->ifsc_code ?? '') . '" '
                    . 'data-branch_name="' . e($row->branch_name ?? '') . '" '
                    . 'data-account_type="' . ($row->account_type ?? '') . '" '
                    . 'data-is_default="' . ($row->is_default ? 1 : 0) . '" '
                    . 'data-status="' . (int) $row->status . '" '
                    . 'data-notes="' . e($row->notes ?? '') . '" '
                    . 'title="Edit" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6" aria-hidden="true"></i></button>';
                $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteAccountBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6" aria-hidden="true"></i></button>';
                $html .= '</div>';

                return $html;
            })
            ->rawColumns(['bank_details', 'account_info', 'opening_bal_formatted', 'current_bal_formatted', 'status_badge', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        if ($request->filled('ifsc_code')) {
            $request->merge([
                'ifsc_code' => strtoupper(preg_replace('/\s+/', '', (string) $request->ifsc_code)),
            ]);
        }

        $validated = $request->validate([
            'bank_name'           => 'required|string|max:150',
            'account_holder_name' => 'required|string|max:150',
            'account_number'      => [
                'required',
                'string',
                'max:50',
                Rule::unique('ba_company_accounts', 'account_number')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId);
                }),
            ],
            'ifsc_code'           => ['nullable', 'string', 'size:11', 'regex:' . self::IFSC_REGEX],
            'branch_name'         => 'nullable|string|max:150',
            'account_type'        => ['nullable', 'integer', Rule::in([
                BaCompanyAccount::TYPE_CURRENT,
                BaCompanyAccount::TYPE_SAVINGS,
                BaCompanyAccount::TYPE_OD,
            ])],
            'opening_balance'     => 'nullable|numeric|min:0',
            'is_default'          => 'nullable|boolean',
            'status'              => 'nullable|integer|in:0,1',
            'notes'               => 'nullable|string|max:1000',
        ], [
            'ifsc_code.size'  => 'IFSC code must be exactly 11 characters.',
            'ifsc_code.regex' => 'Invalid IFSC code. 5th character must be 0.',
        ]);

        DB::beginTransaction();
        try {
            $isDefault = $request->boolean('is_default');
            $status = $request->has('status') ? (int) $request->status : 1;
            $openingBalance = (float) ($validated['opening_balance'] ?? 0);
            $accountType = !empty($validated['account_type']) ? (int) $validated['account_type'] : null;

            if ($isDefault) {
                BaCompanyAccount::forCompany($companyId)->update(['is_default' => false]);
            }

            $account = BaCompanyAccount::create([
                'company_id'          => $companyId,
                'bank_name'           => trim($validated['bank_name']),
                'account_holder_name' => trim($validated['account_holder_name']),
                'account_number'      => trim($validated['account_number']),
                'ifsc_code'           => !empty($validated['ifsc_code']) ? $validated['ifsc_code'] : null,
                'branch_name'         => !empty($validated['branch_name']) ? trim($validated['branch_name']) : null,
                'account_type'        => $accountType,
                'opening_balance'     => $openingBalance,
                'current_balance'     => $openingBalance,
                'is_default'          => $isDefault,
                'status'              => $status,
                'notes'               => $validated['notes'] ?? null,
            ]);

            if ($openingBalance > 0) {
                BaTransaction::create([
                    'company_id'       => $companyId,
                    'bank_account_id'  => $account->id,
                    'type'             => BaTransaction::TYPE_CREDIT,
                    'source_module'    => BaTransaction::SOURCE_OPENING,
                    'reference_id'     => $account->id,
                    'amount'           => $openingBalance,
                    'balance_after'    => $openingBalance,
                    'transaction_date' => now()->toDateString(),
                    'payment_mode'     => null,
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
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to add bank account.',
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $account = BaCompanyAccount::forCompany($companyId)->findOrFail($id);

        if ($request->filled('ifsc_code')) {
            $request->merge([
                'ifsc_code' => strtoupper(preg_replace('/\s+/', '', (string) $request->ifsc_code)),
            ]);
        }

        $validated = $request->validate([
            'bank_name'           => 'required|string|max:150',
            'account_holder_name' => 'required|string|max:150',
            'account_number'      => [
                'required',
                'string',
                'max:50',
                Rule::unique('ba_company_accounts', 'account_number')
                    ->where(function ($query) use ($companyId) {
                        return $query->where('company_id', $companyId);
                    })
                    ->ignore($account->id),
            ],
            'ifsc_code'           => ['nullable', 'string', 'size:11', 'regex:' . self::IFSC_REGEX],
            'branch_name'         => 'nullable|string|max:150',
            'account_type'        => ['nullable', 'integer', Rule::in([
                BaCompanyAccount::TYPE_CURRENT,
                BaCompanyAccount::TYPE_SAVINGS,
                BaCompanyAccount::TYPE_OD,
            ])],
            'is_default'          => 'nullable|boolean',
            'status'              => 'required|integer|in:0,1',
            'notes'               => 'nullable|string|max:1000',
        ], [
            'ifsc_code.size'  => 'IFSC code must be exactly 11 characters.',
            'ifsc_code.regex' => 'Invalid IFSC code. 5th character must be 0.',
        ]);

        DB::beginTransaction();
        try {
            $isDefault = $request->boolean('is_default');
            $accountType = !empty($validated['account_type']) ? (int) $validated['account_type'] : null;

            if ($isDefault) {
                BaCompanyAccount::forCompany($companyId)
                    ->where('id', '!=', $account->id)
                    ->update(['is_default' => false]);
            }

            $account->update([
                'bank_name'           => trim($validated['bank_name']),
                'account_holder_name' => trim($validated['account_holder_name']),
                'account_number'      => trim($validated['account_number']),
                'ifsc_code'           => !empty($validated['ifsc_code']) ? $validated['ifsc_code'] : null,
                'branch_name'         => !empty($validated['branch_name']) ? trim($validated['branch_name']) : null,
                'account_type'        => $accountType,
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
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update bank account.',
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $account = BaCompanyAccount::forCompany($companyId)->findOrFail($id);

        try {
            $hasTransactions = BaTransaction::where('bank_account_id', $account->id)->exists();
            $hasVendorPayments = $account->vendorPayments()->exists();

            if ($hasTransactions || $hasVendorPayments) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Cannot delete bank account with existing transactions or vendor payments. Mark it inactive instead.',
                ], 422);
            }

            $account->delete();

            return response()->json([
                'status'  => 'success',
                'message' => 'Bank account deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete bank account.',
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $accounts = BaCompanyAccount::forCompany($companyId)->latest()->get();
        $company = Company::find($companyId);

        $data = [
            'accounts'     => $accounts,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = Pdf::loadView('ba.pdf.company_accounts_list', $data);

        return $pdf->download('Bank_Accounts_' . date('Ymd_His') . '.pdf');
    }
}
