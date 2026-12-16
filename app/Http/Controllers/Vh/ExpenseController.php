<?php

namespace App\Http\Controllers\Vh;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Project;
use App\Models\VhExpense;
use App\Models\VhVehicle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class ExpenseController extends Controller
{
    public function index()
    {
        $companyId = (int) auth()->user()->company_id;

        $vehicles = VhVehicle::forCompany($companyId)
            ->active()
            ->orderBy('vehicle_number')
            ->get(['id', 'vehicle_number', 'vehicle_type', 'meter_type', 'current_meter', 'project_id']);

        $projects = Schema::hasTable('projects')
            ? Project::where('company_id', $companyId)->orderBy('project_name')->get()
            : collect();

        $summary = VhExpense::forCompany($companyId)
            ->selectRaw('
                COUNT(*) as total_count,
                COALESCE(SUM(amount), 0) as total_amount,
                COALESCE(SUM(CASE WHEN category IN (?, ?) THEN amount ELSE 0 END), 0) as maintenance_amount,
                COALESCE(SUM(CASE WHEN category = ? THEN amount ELSE 0 END), 0) as rent_amount
            ', ['service', 'repair', 'rent'])
            ->first();

        return view('vh.expenses', [
            'title'      => 'VH - Expenses & Service',
            'vehicles'   => $vehicles,
            'projects'   => $projects,
            'categories' => VhExpense::CATEGORIES,
            'summary'    => $summary,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $vehicleFilter = $request->input('vehicle_id');
        $categoryFilter = $request->input('category');
        $monthFilter = $request->input('month');

        $query = VhExpense::query()
            ->join('vh_vehicles as v', function ($join) use ($companyId) {
                $join->on('v.id', '=', 'vh_expenses.vehicle_id')
                    ->where('v.company_id', '=', $companyId);
            })
            ->leftJoin('projects as p', function ($join) use ($companyId) {
                $join->on('p.id', '=', 'vh_expenses.project_id')
                    ->where('p.company_id', '=', $companyId);
            })
            ->where('vh_expenses.company_id', $companyId)
            ->when($vehicleFilter !== null && $vehicleFilter !== '', function ($q) use ($vehicleFilter) {
                $q->where('vh_expenses.vehicle_id', (int) $vehicleFilter);
            })
            ->when($categoryFilter !== null && $categoryFilter !== '', function ($q) use ($categoryFilter) {
                $q->where('vh_expenses.category', $categoryFilter);
            })
            ->when($monthFilter && preg_match('/^\d{4}-\d{2}$/', $monthFilter), function ($q) use ($monthFilter) {
                $start = Carbon::createFromFormat('Y-m', $monthFilter)->startOfMonth()->toDateString();
                $end = Carbon::createFromFormat('Y-m', $monthFilter)->endOfMonth()->toDateString();
                $q->whereBetween('vh_expenses.expense_date', [$start, $end]);
            })
            ->select([
                'vh_expenses.id',
                'vh_expenses.vehicle_id',
                'vh_expenses.project_id',
                'vh_expenses.expense_date',
                'vh_expenses.category',
                'vh_expenses.meter_reading',
                'vh_expenses.amount',
                'vh_expenses.vendor_name',
                'vh_expenses.bill_number',
                'vh_expenses.description',
                'v.vehicle_number',
                'v.vehicle_type',
                'v.meter_type',
                'p.project_name',
            ]);

        return DataTables::of($query)
            ->addColumn('date_formatted', function ($row) {
                return Carbon::parse($row->expense_date)->format('d-M-Y');
            })
            ->filterColumn('vehicle_col', function ($q, $keyword) {
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('v.vehicle_number', 'like', "%{$keyword}%")
                        ->orWhere('v.vehicle_type', 'like', "%{$keyword}%");
                });
            })
            ->addColumn('vehicle_col', function ($row) {
                return '<div class="fw-bold text-dark">' . e($row->vehicle_number) . '</div>'
                    . '<small class="text-muted">' . e($row->vehicle_type) . '</small>';
            })
            ->addColumn('category_badge', function ($row) {
                $label = VhExpense::CATEGORIES[$row->category] ?? ucfirst((string) $row->category);
                $meterHtml = '';
                if ($row->meter_reading !== null) {
                    $unit = $row->meter_type === VhVehicle::METER_HRS ? 'HRS' : 'KM';
                    $meterHtml = '<small class="text-muted d-block mt-1">Meter: ' . number_format((float) $row->meter_reading, 1) . ' ' . e($unit) . '</small>';
                }
                return '<span class="badge bg-primary-subtle text-primary border">' . e($label) . '</span>' . $meterHtml;
            })
            ->addColumn('amount_formatted', function ($row) {
                return '<span class="fw-bold text-dark">&#8377;' . number_format((float) $row->amount, 2) . '</span>';
            })
            ->addColumn('vendor_site_col', function ($row) {
                $vendorParts = array_filter([
                    $row->vendor_name ? e($row->vendor_name) : null,
                    $row->bill_number ? 'Bill #' . e($row->bill_number) : null,
                ]);
                $top = !empty($vendorParts)
                    ? '<div class="small fw-semibold text-dark">' . implode(' &bull; ', $vendorParts) . '</div>'
                    : '<div class="small text-muted">-</div>';
                $site = $row->project_name
                    ? '<small class="text-muted d-block">' . e($row->project_name) . '</small>'
                    : '';
                return $top . $site;
            })
            ->addColumn('action', function ($row) {
                $payload = [
                    'id'            => $row->id,
                    'vehicle_id'    => $row->vehicle_id,
                    'project_id'    => $row->project_id,
                    'expense_date'  => Carbon::parse($row->expense_date)->format('Y-m-d'),
                    'category'      => $row->category,
                    'meter_reading' => $row->meter_reading,
                    'amount'        => $row->amount,
                    'vendor_name'   => $row->vendor_name,
                    'bill_number'   => $row->bill_number,
                    'description'   => $row->description,
                ];

                return '<div class="d-flex align-items-center justify-content-center gap-1">'
                    . '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editExpenseBtn" '
                    . 'data-expense="' . e(json_encode($payload)) . '" title="Edit Expense" '
                    . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-pencil fs-6" aria-hidden="true"></i></button>'
                    . '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteExpenseBtn" '
                    . 'data-id="' . $row->id . '" title="Delete Expense" '
                    . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-trash fs-6" aria-hidden="true"></i></button>'
                    . '</div>';
            })
            ->rawColumns(['vehicle_col', 'category_badge', 'amount_formatted', 'vendor_site_col', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $userId = (int) auth()->id();

        $validated = $request->validate([
            'vehicle_id'    => [
                'required',
                'integer',
                Rule::exists('vh_vehicles', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'project_id'    => ['nullable', 'integer'],
            'expense_date'  => ['required', 'date'],
            'category'      => ['required', 'string', Rule::in(array_keys(VhExpense::CATEGORIES))],
            'meter_reading' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'amount'        => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'vendor_name'   => ['nullable', 'string', 'max:120'],
            'bill_number'   => ['nullable', 'string', 'max:60'],
            'description'   => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($companyId, $userId, $validated) {
                $vehicle = VhVehicle::forCompany($companyId)->lockForUpdate()->findOrFail((int) $validated['vehicle_id']);
                $meterVal = isset($validated['meter_reading']) && $validated['meter_reading'] !== ''
                    ? round((float) $validated['meter_reading'], 2)
                    : null;

                VhExpense::create([
                    'company_id'    => $companyId,
                    'vehicle_id'    => $vehicle->id,
                    'project_id'    => $validated['project_id'] ?? $vehicle->project_id,
                    'expense_date'  => $validated['expense_date'],
                    'category'      => $validated['category'],
                    'meter_reading' => $meterVal,
                    'amount'        => round((float) $validated['amount'], 2),
                    'vendor_name'   => isset($validated['vendor_name']) ? trim($validated['vendor_name']) : null,
                    'bill_number'   => isset($validated['bill_number']) ? trim($validated['bill_number']) : null,
                    'description'   => isset($validated['description']) ? trim($validated['description']) : null,
                    'created_by'    => $userId,
                ]);

                if ($meterVal !== null && $meterVal > (float) $vehicle->current_meter) {
                    $vehicle->update(['current_meter' => $meterVal]);
                }
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Expense entry saved successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to save expense.',
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $expense = VhExpense::forCompany($companyId)->findOrFail($id);

        $validated = $request->validate([
            'vehicle_id'    => [
                'required',
                'integer',
                Rule::exists('vh_vehicles', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'project_id'    => ['nullable', 'integer'],
            'expense_date'  => ['required', 'date'],
            'category'      => ['required', 'string', Rule::in(array_keys(VhExpense::CATEGORIES))],
            'meter_reading' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'amount'        => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'vendor_name'   => ['nullable', 'string', 'max:120'],
            'bill_number'   => ['nullable', 'string', 'max:60'],
            'description'   => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($companyId, $expense, $validated) {
                $vehicle = VhVehicle::forCompany($companyId)->lockForUpdate()->findOrFail((int) $validated['vehicle_id']);
                $meterVal = isset($validated['meter_reading']) && $validated['meter_reading'] !== ''
                    ? round((float) $validated['meter_reading'], 2)
                    : null;

                $expense->update([
                    'vehicle_id'    => $vehicle->id,
                    'project_id'    => $validated['project_id'] ?? null,
                    'expense_date'  => $validated['expense_date'],
                    'category'      => $validated['category'],
                    'meter_reading' => $meterVal,
                    'amount'        => round((float) $validated['amount'], 2),
                    'vendor_name'   => isset($validated['vendor_name']) ? trim($validated['vendor_name']) : null,
                    'bill_number'   => isset($validated['bill_number']) ? trim($validated['bill_number']) : null,
                    'description'   => isset($validated['description']) ? trim($validated['description']) : null,
                ]);

                if ($meterVal !== null && $meterVal > (float) $vehicle->current_meter) {
                    $vehicle->update(['current_meter' => $meterVal]);
                }
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Expense updated successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update expense.',
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $expense = VhExpense::forCompany($companyId)->findOrFail($id);
        $expense->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Expense deleted successfully.',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $vehicleFilter = $request->input('vehicle_id');
        $categoryFilter = $request->input('category');
        $monthFilter = $request->input('month');

        $expenses = VhExpense::query()
            ->join('vh_vehicles as v', function ($join) use ($companyId) {
                $join->on('v.id', '=', 'vh_expenses.vehicle_id')
                    ->where('v.company_id', '=', $companyId);
            })
            ->leftJoin('projects as p', function ($join) use ($companyId) {
                $join->on('p.id', '=', 'vh_expenses.project_id')
                    ->where('p.company_id', '=', $companyId);
            })
            ->where('vh_expenses.company_id', $companyId)
            ->when($vehicleFilter !== null && $vehicleFilter !== '', fn($q) => $q->where('vh_expenses.vehicle_id', (int) $vehicleFilter))
            ->when($categoryFilter !== null && $categoryFilter !== '', fn($q) => $q->where('vh_expenses.category', $categoryFilter))
            ->when($monthFilter && preg_match('/^\d{4}-\d{2}$/', $monthFilter), function ($q) use ($monthFilter) {
                $start = Carbon::createFromFormat('Y-m', $monthFilter)->startOfMonth()->toDateString();
                $end = Carbon::createFromFormat('Y-m', $monthFilter)->endOfMonth()->toDateString();
                $q->whereBetween('vh_expenses.expense_date', [$start, $end]);
            })
            ->orderByDesc('vh_expenses.expense_date')
            ->orderByDesc('vh_expenses.id')
            ->select([
                'vh_expenses.*',
                'v.vehicle_number',
                'p.project_name',
            ])
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('vh.pdf.expenses_list', [
            'expenses'     => $expenses,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ]);

        return $pdf->download('Vehicle_Expenses_' . date('Ymd_His') . '.pdf');
    }
}
