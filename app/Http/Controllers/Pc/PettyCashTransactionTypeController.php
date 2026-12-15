<?php

namespace App\Http\Controllers\Pc;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\PettyCashTransaction;
use App\Models\PettyCashTransactionType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class PettyCashTransactionTypeController extends Controller
{
    public function index(Request $request)
    {
        $data['title'] = 'PC - Transaction Types Management';
        return view('pc.view_transaction_type', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $types = PettyCashTransactionType::where('company_id', $companyId);

        return DataTables::of($types)
            ->addIndexColumn()
            ->addColumn('type_name_col', function ($row) {
                return '<div class="fw-bold text-dark">' . e($row->type_name) . '</div>';
            })
            ->addColumn('deduct_badge', function ($row) {
                $checked = (int) $row->is_deduct_from_salary === 1 ? 'checked' : '';
                return '<div class="form-check form-switch d-flex justify-content-center align-items-center mb-0">
                    <input class="form-check-input deduction-toggle" type="checkbox" data-id="' . $row->id . '" ' . $checked . ' aria-label="Toggle salary deduction" style="cursor:pointer; width:38px; height:20px;">
                </div>';
            })
            ->addColumn('status_badge', function ($row) {
                $checked = (int) $row->status === 1 ? 'checked' : '';
                return '<div class="form-check form-switch d-flex justify-content-center align-items-center mb-0">
                    <input class="form-check-input status-toggle" type="checkbox" data-id="' . $row->id . '" ' . $checked . ' aria-label="Toggle transaction type status" style="cursor:pointer; width:38px; height:20px;">
                </div>';
            })
            ->addColumn('action', function ($row) {
                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editTypeBtn" data-id="' . $row->id . '" data-name="' . e($row->type_name) . '" data-deduct="' . (int) $row->is_deduct_from_salary . '" title="Edit" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6" aria-hidden="true"></i></button>';
                $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteTypeBtn" data-id="' . $row->id . '" title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6" aria-hidden="true"></i></button>';
                $html .= '</div>';
                return $html;
            })
            ->rawColumns(['type_name_col', 'deduct_badge', 'status_badge', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        if ($request->filled('type_name')) {
            $request->merge(['type_name' => trim((string) $request->type_name)]);
        }

        $request->validate([
            'type_name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('petty_cash_transaction_types', 'type_name')
                    ->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'is_deduct_from_salary' => 'nullable|boolean',
        ], [
            'type_name.unique' => 'This transaction type already exists.',
        ]);

        try {
            PettyCashTransactionType::create([
                'company_id' => $companyId,
                'type_name' => trim($request->type_name),
                'is_deduct_from_salary' => $request->boolean('is_deduct_from_salary'),
                'status' => 1,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Transaction type added successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to add transaction type.',
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $type = PettyCashTransactionType::where('company_id', $companyId)->findOrFail($id);

        if ($request->filled('type_name')) {
            $request->merge(['type_name' => trim((string) $request->type_name)]);
        }

        $request->validate([
            'type_name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('petty_cash_transaction_types', 'type_name')
                    ->where(fn($q) => $q->where('company_id', $companyId))
                    ->ignore($type->id),
            ],
            'is_deduct_from_salary' => 'nullable|boolean',
        ], [
            'type_name.unique' => 'This transaction type already exists.',
        ]);

        try {
            $type->update([
                'type_name' => trim($request->type_name),
                'is_deduct_from_salary' => $request->boolean('is_deduct_from_salary'),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Transaction type updated successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update transaction type.',
            ], 500);
        }
    }

    public function toggleDeduction(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $request->validate([
            'id' => [
                'required',
                'integer',
                Rule::exists('petty_cash_transaction_types', 'id')
                    ->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'is_deduct_from_salary' => 'required|in:0,1',
        ]);

        $type = PettyCashTransactionType::where('company_id', $companyId)->findOrFail((int) $request->id);
        $type->is_deduct_from_salary = (int) $request->is_deduct_from_salary;
        $type->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Salary deduction setting updated.',
        ]);
    }

    public function updateStatus(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $request->validate([
            'id' => [
                'required',
                'integer',
                Rule::exists('petty_cash_transaction_types', 'id')
                    ->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'status' => 'required|in:0,1',
        ]);

        $type = PettyCashTransactionType::where('company_id', $companyId)->findOrFail((int) $request->id);
        $type->status = (int) $request->status;
        $type->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Status updated successfully.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $type = PettyCashTransactionType::where('company_id', $companyId)->findOrFail($id);

        try {
            $inUse = PettyCashTransaction::where('company_id', $companyId)
                ->where('transaction_type', $type->id)
                ->exists();

            if ($inUse) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot delete transaction type because it is used in existing entries. Mark it inactive instead.',
                ], 422);
            }

            $type->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Transaction type deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete transaction type.',
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $types = PettyCashTransactionType::where('company_id', $companyId)->latest()->get();
        $company = Company::find($companyId);

        $data = [
            'types'        => $types,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = Pdf::loadView('pc.pdf.transaction_types_list', $data);
        return $pdf->download('Transaction_Types_' . date('Ymd_His') . '.pdf');
    }
}
