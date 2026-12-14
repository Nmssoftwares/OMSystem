<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\MasterBank;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class MasterBankController extends Controller
{
    public function index()
    {
        return view('ba.view_bank_list', [
            'title' => 'BA - Bank List',
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $query = MasterBank::query()
            ->availableForCompany($companyId)
            ->orderByRaw('CASE WHEN company_id = ? THEN 0 ELSE 1 END', [$companyId])
            ->orderBy('name');

        return DataTables::of($query)
            ->addColumn('bank_name_col', function ($row) use ($companyId) {
                $isCustom = $row->canManageByCompany($companyId);
                $badge = $isCustom
                    ? '<span class="badge bg-primary-subtle text-primary border ms-2">Custom</span>'
                    : '<span class="badge bg-light text-secondary border ms-2">Global</span>';

                return '<div class="fw-bold text-dark">' . e($row->name) . $badge . '</div>';
            })
            ->addColumn('short_code_col', fn($row) => $row->short_code ? e($row->short_code) : '<span class="text-muted">-</span>')
            ->addColumn('ifsc_prefix_col', fn($row) => $row->ifsc_prefix ? e($row->ifsc_prefix) : '<span class="text-muted">-</span>')
            ->addColumn('status_badge', function ($row) {
                return $row->is_active
                    ? '<span class="badge bg-success-subtle text-success border">Active</span>'
                    : '<span class="badge bg-secondary-subtle text-secondary border">Inactive</span>';
            })
            ->addColumn('action', function ($row) use ($companyId) {
                if (!$row->canManageByCompany($companyId)) {
                    return '<span class="text-muted small"><i class="bi bi-lock-fill me-1" aria-hidden="true"></i>Default</span>';
                }

                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editBankBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-name="' . e($row->name) . '" '
                    . 'data-short_code="' . e($row->short_code ?? '') . '" '
                    . 'data-ifsc_prefix="' . e($row->ifsc_prefix ?? '') . '" '
                    . 'data-is_active="' . ($row->is_active ? 1 : 0) . '" '
                    . 'title="Edit" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6" aria-hidden="true"></i></button>';
                $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteBankBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6" aria-hidden="true"></i></button>';
                $html .= '</div>';

                return $html;
            })
            ->rawColumns(['bank_name_col', 'short_code_col', 'ifsc_prefix_col', 'status_badge', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $validated = $request->validate([
            'name'        => [
                'required',
                'string',
                'max:150',
                Rule::unique('master_banks', 'name')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'short_code'  => ['nullable', 'string', 'max:30'],
            'ifsc_prefix' => ['nullable', 'string', 'max:20'],
            'is_active'   => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Please enter a bank name.',
            'name.unique'   => 'This bank name already exists in your company list.',
        ]);

        $clean = fn($val) => ($val !== null && trim((string) $val) !== '') ? trim((string) $val) : null;

        try {
            MasterBank::create([
                'company_id'  => $companyId,
                'name'        => $clean($validated['name']),
                'short_code'  => $clean($validated['short_code'] ?? null) ? strtoupper($clean($validated['short_code'])) : null,
                'ifsc_prefix' => $clean($validated['ifsc_prefix'] ?? null) ? strtoupper($clean($validated['ifsc_prefix'])) : null,
                'is_active'   => $request->has('is_active') ? (bool) $request->boolean('is_active') : true,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Custom bank added successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to add bank.',
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $bank = MasterBank::findOrFail($id);

        if (!$bank->canManageByCompany($companyId)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Global banks cannot be edited.',
            ], 403);
        }

        $validated = $request->validate([
            'name'        => [
                'required',
                'string',
                'max:150',
                Rule::unique('master_banks', 'name')
                    ->where(fn($q) => $q->where('company_id', $companyId))
                    ->ignore($bank->id),
            ],
            'short_code'  => ['nullable', 'string', 'max:30'],
            'ifsc_prefix' => ['nullable', 'string', 'max:20'],
            'is_active'   => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Please enter a bank name.',
            'name.unique'   => 'This bank name already exists in your company list.',
        ]);

        $clean = fn($val) => ($val !== null && trim((string) $val) !== '') ? trim((string) $val) : null;

        try {
            $bank->update([
                'name'        => $clean($validated['name']),
                'short_code'  => $clean($validated['short_code'] ?? null) ? strtoupper($clean($validated['short_code'])) : null,
                'ifsc_prefix' => $clean($validated['ifsc_prefix'] ?? null) ? strtoupper($clean($validated['ifsc_prefix'])) : null,
                'is_active'   => $request->has('is_active') ? (bool) $request->boolean('is_active') : $bank->is_active,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Bank updated successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update bank.',
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $bank = MasterBank::findOrFail($id);

        if (!$bank->canManageByCompany($companyId)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Global banks cannot be deleted.',
            ], 403);
        }

        try {
            $bank->delete();

            return response()->json([
                'status'  => 'success',
                'message' => 'Bank deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete bank.',
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;

        $banks = MasterBank::query()
            ->availableForCompany($companyId)
            ->orderByRaw('CASE WHEN company_id = ? THEN 0 ELSE 1 END', [$companyId])
            ->orderBy('name')
            ->get();

        $company = Company::find($companyId);

        $data = [
            'banks'        => $banks,
            'companyId'    => $companyId,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = Pdf::loadView('ba.pdf.bank_list', $data);

        return $pdf->download('Bank_List_' . date('Ymd_His') . '.pdf');
    }
}
