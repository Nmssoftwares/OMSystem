<?php

namespace App\Http\Controllers\Vh;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use App\Models\VhAssignment;
use App\Models\VhVehicle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class AssignmentController extends Controller
{
    public function index()
    {
        $companyId = (int) auth()->user()->company_id;

        $vehicles = VhVehicle::forCompany($companyId)
            ->active()
            ->orderBy('vehicle_number')
            ->get(['id', 'vehicle_number', 'vehicle_type', 'meter_type', 'current_meter', 'project_id', 'assigned_driver_id']);

        $projects = Schema::hasTable('projects')
            ? Project::where('company_id', $companyId)->orderBy('project_name')->get()
            : collect();

        $drivers = User::where('company_id', $companyId)
            ->where('status', 1)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'employee_code']);

        return view('vh.assignments', [
            'title'    => 'VH - Site Assignments',
            'vehicles' => $vehicles,
            'projects' => $projects,
            'drivers'  => $drivers,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $vehicleFilter = $request->input('vehicle_id');
        $projectFilter = $request->input('project_id');
        $statusFilter = $request->input('status');

        $query = VhAssignment::query()
            ->join('vh_vehicles as v', function ($join) use ($companyId) {
                $join->on('v.id', '=', 'vh_assignments.vehicle_id')
                    ->where('v.company_id', '=', $companyId);
            })
            ->leftJoin('projects as p', function ($join) use ($companyId) {
                $join->on('p.id', '=', 'vh_assignments.project_id')
                    ->where('p.company_id', '=', $companyId);
            })
            ->leftJoin('users as drv', function ($join) use ($companyId) {
                $join->on('drv.id', '=', 'vh_assignments.driver_id')
                    ->where('drv.company_id', '=', $companyId);
            })
            ->where('vh_assignments.company_id', $companyId)
            ->when($vehicleFilter !== null && $vehicleFilter !== '', fn($q) => $q->where('vh_assignments.vehicle_id', (int) $vehicleFilter))
            ->when($projectFilter !== null && $projectFilter !== '', fn($q) => $q->where('vh_assignments.project_id', (int) $projectFilter))
            ->when($statusFilter !== null && $statusFilter !== '', fn($q) => $q->where('vh_assignments.status', $statusFilter))
            ->select([
                'vh_assignments.id',
                'vh_assignments.vehicle_id',
                'vh_assignments.project_id',
                'vh_assignments.driver_id',
                'vh_assignments.assigned_from',
                'vh_assignments.assigned_to',
                'vh_assignments.start_meter',
                'vh_assignments.end_meter',
                'vh_assignments.status',
                'vh_assignments.remarks',
                'v.vehicle_number',
                'v.vehicle_type',
                'v.meter_type',
                'p.project_name',
                'drv.first_name as driver_first_name',
                'drv.last_name as driver_last_name',
                'drv.employee_code as driver_code',
            ]);

        return DataTables::of($query)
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
            ->addColumn('site_col', function ($row) {
                return $row->project_name
                    ? '<span class="fw-semibold text-dark">' . e($row->project_name) . '</span>'
                    : '<span class="text-muted">Unassigned</span>';
            })
            ->addColumn('driver_col', function ($row) {
                $name = trim(($row->driver_first_name ?? '') . ' ' . ($row->driver_last_name ?? ''));
                if ($name === '') {
                    return '<span class="text-muted">-</span>';
                }
                $code = $row->driver_code ? '<small class="text-muted d-block">[' . e($row->driver_code) . ']</small>' : '';
                return '<div class="small fw-semibold text-dark">' . e($name) . '</div>' . $code;
            })
            ->addColumn('period_col', function ($row) {
                $from = Carbon::parse($row->assigned_from)->format('d-M-Y');
                $to = $row->assigned_to ? Carbon::parse($row->assigned_to)->format('d-M-Y') : 'Present';
                return '<div class="small text-dark">' . e($from) . ' &rarr; ' . e($to) . '</div>';
            })
            ->addColumn('status_badge', function ($row) {
                return $row->status === VhAssignment::STATUS_ACTIVE
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-secondary">Completed</span>';
            })
            ->addColumn('action', function ($row) {
                $payload = [
                    'id'            => $row->id,
                    'vehicle_id'    => $row->vehicle_id,
                    'project_id'    => $row->project_id,
                    'driver_id'     => $row->driver_id,
                    'assigned_from' => Carbon::parse($row->assigned_from)->format('Y-m-d'),
                    'assigned_to'   => $row->assigned_to ? Carbon::parse($row->assigned_to)->format('Y-m-d') : '',
                    'start_meter'   => $row->start_meter,
                    'end_meter'     => $row->end_meter,
                    'status'        => $row->status,
                    'remarks'       => $row->remarks,
                ];

                return '<div class="d-flex align-items-center justify-content-center gap-1">'
                    . '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editAssignmentBtn" '
                    . 'data-assignment="' . e(json_encode($payload)) . '" title="Edit Assignment" '
                    . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-pencil fs-6" aria-hidden="true"></i></button>'
                    . '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteAssignmentBtn" '
                    . 'data-id="' . $row->id . '" title="Delete Assignment" '
                    . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-trash fs-6" aria-hidden="true"></i></button>'
                    . '</div>';
            })
            ->rawColumns(['vehicle_col', 'site_col', 'driver_col', 'period_col', 'status_badge', 'action'])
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
            'driver_id'     => ['nullable', 'integer'],
            'assigned_from' => ['required', 'date'],
            'assigned_to'   => ['nullable', 'date', 'after_or_equal:assigned_from'],
            'start_meter'   => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'end_meter'     => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'status'        => ['nullable', Rule::in([VhAssignment::STATUS_ACTIVE, VhAssignment::STATUS_COMPLETED])],
            'remarks'       => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($companyId, $userId, $validated) {
                $vehicle = VhVehicle::forCompany($companyId)->lockForUpdate()->findOrFail((int) $validated['vehicle_id']);
                $status = $validated['status'] ?? VhAssignment::STATUS_ACTIVE;

                if ($status === VhAssignment::STATUS_ACTIVE) {
                    VhAssignment::forCompany($companyId)
                        ->where('vehicle_id', $vehicle->id)
                        ->where('status', VhAssignment::STATUS_ACTIVE)
                        ->update([
                            'status'      => VhAssignment::STATUS_COMPLETED,
                            'assigned_to' => $validated['assigned_from'],
                        ]);
                }

                VhAssignment::create([
                    'company_id'    => $companyId,
                    'vehicle_id'    => $vehicle->id,
                    'project_id'    => $validated['project_id'] ?? null,
                    'driver_id'     => $validated['driver_id'] ?? null,
                    'assigned_from' => $validated['assigned_from'],
                    'assigned_to'   => $validated['assigned_to'] ?? null,
                    'start_meter'   => isset($validated['start_meter']) && $validated['start_meter'] !== '' ? round((float) $validated['start_meter'], 2) : (float) $vehicle->current_meter,
                    'end_meter'     => isset($validated['end_meter']) && $validated['end_meter'] !== '' ? round((float) $validated['end_meter'], 2) : null,
                    'status'        => $status,
                    'remarks'       => isset($validated['remarks']) ? trim($validated['remarks']) : null,
                    'created_by'    => $userId,
                ]);

                if ($status === VhAssignment::STATUS_ACTIVE) {
                    $vehicle->update([
                        'project_id'         => $validated['project_id'] ?? null,
                        'assigned_driver_id' => $validated['driver_id'] ?? null,
                    ]);
                }
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Site assignment saved successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to save assignment.',
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $assignment = VhAssignment::forCompany($companyId)->findOrFail($id);

        $validated = $request->validate([
            'vehicle_id'    => [
                'required',
                'integer',
                Rule::exists('vh_vehicles', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'project_id'    => ['nullable', 'integer'],
            'driver_id'     => ['nullable', 'integer'],
            'assigned_from' => ['required', 'date'],
            'assigned_to'   => ['nullable', 'date', 'after_or_equal:assigned_from'],
            'start_meter'   => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'end_meter'     => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'status'        => ['required', Rule::in([VhAssignment::STATUS_ACTIVE, VhAssignment::STATUS_COMPLETED])],
            'remarks'       => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($companyId, $assignment, $validated) {
                $vehicle = VhVehicle::forCompany($companyId)->lockForUpdate()->findOrFail((int) $validated['vehicle_id']);

                $assignment->update([
                    'vehicle_id'    => $vehicle->id,
                    'project_id'    => $validated['project_id'] ?? null,
                    'driver_id'     => $validated['driver_id'] ?? null,
                    'assigned_from' => $validated['assigned_from'],
                    'assigned_to'   => $validated['assigned_to'] ?? null,
                    'start_meter'   => isset($validated['start_meter']) && $validated['start_meter'] !== '' ? round((float) $validated['start_meter'], 2) : null,
                    'end_meter'     => isset($validated['end_meter']) && $validated['end_meter'] !== '' ? round((float) $validated['end_meter'], 2) : null,
                    'status'        => $validated['status'],
                    'remarks'       => isset($validated['remarks']) ? trim($validated['remarks']) : null,
                ]);

                if ($validated['status'] === VhAssignment::STATUS_ACTIVE) {
                    $vehicle->update([
                        'project_id'         => $validated['project_id'] ?? null,
                        'assigned_driver_id' => $validated['driver_id'] ?? null,
                    ]);
                }
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Assignment updated successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update assignment.',
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $assignment = VhAssignment::forCompany($companyId)->findOrFail($id);
        $assignment->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Assignment deleted successfully.',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $vehicleFilter = $request->input('vehicle_id');
        $projectFilter = $request->input('project_id');
        $statusFilter = $request->input('status');

        $assignments = VhAssignment::query()
            ->join('vh_vehicles as v', function ($join) use ($companyId) {
                $join->on('v.id', '=', 'vh_assignments.vehicle_id')
                    ->where('v.company_id', '=', $companyId);
            })
            ->leftJoin('projects as p', function ($join) use ($companyId) {
                $join->on('p.id', '=', 'vh_assignments.project_id')
                    ->where('p.company_id', '=', $companyId);
            })
            ->leftJoin('users as drv', function ($join) use ($companyId) {
                $join->on('drv.id', '=', 'vh_assignments.driver_id')
                    ->where('drv.company_id', '=', $companyId);
            })
            ->where('vh_assignments.company_id', $companyId)
            ->when($vehicleFilter !== null && $vehicleFilter !== '', fn($q) => $q->where('vh_assignments.vehicle_id', (int) $vehicleFilter))
            ->when($projectFilter !== null && $projectFilter !== '', fn($q) => $q->where('vh_assignments.project_id', (int) $projectFilter))
            ->when($statusFilter !== null && $statusFilter !== '', fn($q) => $q->where('vh_assignments.status', $statusFilter))
            ->orderByDesc('vh_assignments.assigned_from')
            ->orderByDesc('vh_assignments.id')
            ->select([
                'vh_assignments.*',
                'v.vehicle_number',
                'p.project_name',
                'drv.first_name as driver_first_name',
                'drv.last_name as driver_last_name',
            ])
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('vh.pdf.assignments_list', [
            'assignments'  => $assignments,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ]);

        return $pdf->download('Site_Assignments_' . date('Ymd_His') . '.pdf');
    }
}
