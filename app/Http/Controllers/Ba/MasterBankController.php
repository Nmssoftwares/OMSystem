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
    private const IFSC_PREFIX_REGEX = '/^[A-Z]{4}0$/';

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
            ->addColumn('status_badge', function ($row) use ($companyId) {
                $checked = $row->is_active ? 'checked' : '';

                if (!$row->canManageByCompany($companyId)) {
                    return $row->is_active
                        ? '<span class="badge bg-success-subtle text-success border">Active</span>'
                        : '<span class="badge bg-secondary-subtle text-secondary border">Inactive</span>';
                }

                return '<div class="form-check form-switch d-inline-flex align-items-center justify-content-center gap-2 m-0">'
                    . '<input class="form-check-input bank-status-toggle" type="checkbox" role="switch" data-id="' . $row->id . '" ' . $checked . ' aria-label="Toggle bank status">'
                    . '</div>';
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

        if ($request->filled('ifsc_prefix')) {
            $request->merge([
                'ifsc_prefix' => strtoupper(preg_replace('/\s+/', '', (string) $request->ifsc_prefix)),
            ]);
        }

        $validated = $request->validate([
            'name'        => [
                'required',
                'string',
                'max:150',
                Rule::unique('master_banks', 'name')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'short_code'  => ['nullable', 'string', 'max:30'],
            'ifsc_prefix' => ['nullable', 'string', 'size:5', 'regex:' . self::IFSC_PREFIX_REGEX],
        ], [
            'name.required'      => 'Please enter a bank name.',
            'name.unique'        => 'This bank name already exists in your company list.',
            'ifsc_prefix.size'   => 'IFSC prefix must be 5 characters (4 letters + 0).',
            'ifsc_prefix.regex'  => 'Invalid IFSC prefix. 5th character must be 0.',
        ]);

        $clean = fn($val) => ($val !== null && trim((string) $val) !== '') ? trim((string) $val) : null;

        try {
            MasterBank::create([
                'company_id'  => $companyId,
                'name'        => $clean($validated['name']),
                'short_code'  => $clean($validated['short_code'] ?? null) ? strtoupper($clean($validated['short_code'])) : null,
                'ifsc_prefix' => $clean($validated['ifsc_prefix'] ?? null) ? strtoupper($clean($validated['ifsc_prefix'])) : null,
                'is_active'   => true,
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

        if ($request->filled('ifsc_prefix')) {
            $request->merge([
                'ifsc_prefix' => strtoupper(preg_replace('/\s+/', '', (string) $request->ifsc_prefix)),
            ]);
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
            'ifsc_prefix' => ['nullable', 'string', 'size:5', 'regex:' . self::IFSC_PREFIX_REGEX],
        ], [
            'name.required'      => 'Please enter a bank name.',
            'name.unique'        => 'This bank name already exists in your company list.',
            'ifsc_prefix.size'   => 'IFSC prefix must be 5 characters (4 letters + 0).',
            'ifsc_prefix.regex'  => 'Invalid IFSC prefix. 5th character must be 0.',
        ]);

        $clean = fn($val) => ($val !== null && trim((string) $val) !== '') ? trim((string) $val) : null;

        try {
            $bank->update([
                'name'        => $clean($validated['name']),
                'short_code'  => $clean($validated['short_code'] ?? null) ? strtoupper($clean($validated['short_code'])) : null,
                'ifsc_prefix' => $clean($validated['ifsc_prefix'] ?? null) ? strtoupper($clean($validated['ifsc_prefix'])) : null,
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

    public function updateStatus(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $validated = $request->validate([
            'id'        => ['required', 'integer', 'exists:master_banks,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        $bank = MasterBank::findOrFail((int) $validated['id']);

        if (!$bank->canManageByCompany($companyId)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Global banks status cannot be changed.',
            ], 403);
        }

        try {
            $isActive = (bool) $validated['is_active'];
            $bank->update(['is_active' => $isActive]);

            return response()->json([
                'status'  => 'success',
                'message' => $isActive ? 'Bank marked as active.' : 'Bank marked as inactive.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update bank status.',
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
