<?php

namespace App\Http\Controllers\Vh;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use App\Models\VhVehicle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class VehicleController extends Controller
{
    public function index()
    {
        $companyId = (int) auth()->user()->company_id;

        $projects = Schema::hasTable('projects')
            ? Project::where('company_id', $companyId)->orderBy('project_name')->get()
            : collect();

        $drivers = User::where('company_id', $companyId)
            ->where('status', 1)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'employee_code']);

        $summary = VhVehicle::forCompany($companyId)
            ->selectRaw('
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END), 0) as active_count,
                COALESCE(SUM(CASE WHEN ownership_type = ? THEN 1 ELSE 0 END), 0) as owned_count,
                COALESCE(SUM(CASE WHEN ownership_type = ? THEN 1 ELSE 0 END), 0) as rented_count
            ', [VhVehicle::OWNERSHIP_OWNED, VhVehicle::OWNERSHIP_RENTED])
            ->first();

        return view('vh.vehicles', [
            'title'          => 'VH - Vehicles Master',
            'projects'       => $projects,
            'drivers'        => $drivers,
            'summary'        => $summary,
            'ownershipTypes' => VhVehicle::OWNERSHIP_TYPES,
            'meterTypes'     => VhVehicle::METER_TYPES,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $ownershipFilter = $request->input('ownership_type');
        $meterFilter = $request->input('meter_type');
        $statusFilter = $request->input('status');

        $query = VhVehicle::query()
            ->leftJoin('projects as p', function ($join) use ($companyId) {
                $join->on('p.id', '=', 'vh_vehicles.project_id')
                    ->where('p.company_id', '=', $companyId);
            })
            ->leftJoin('users as drv', function ($join) use ($companyId) {
                $join->on('drv.id', '=', 'vh_vehicles.assigned_driver_id')
                    ->where('drv.company_id', '=', $companyId);
            })
            ->where('vh_vehicles.company_id', $companyId)
            ->when(in_array($ownershipFilter, [VhVehicle::OWNERSHIP_OWNED, VhVehicle::OWNERSHIP_RENTED], true), function ($q) use ($ownershipFilter) {
                $q->where('vh_vehicles.ownership_type', $ownershipFilter);
            })
            ->when(in_array($meterFilter, [VhVehicle::METER_KM, VhVehicle::METER_HRS], true), function ($q) use ($meterFilter) {
                $q->where('vh_vehicles.meter_type', $meterFilter);
            })
            ->when($statusFilter !== null && $statusFilter !== '', function ($q) use ($statusFilter) {
                $q->where('vh_vehicles.status', (int) $statusFilter);
            })
            ->select([
                'vh_vehicles.id',
                'vh_vehicles.vehicle_number',
                'vh_vehicles.vehicle_type',
                'vh_vehicles.make_model',
                'vh_vehicles.ownership_type',
                'vh_vehicles.rent_amount',
                'vh_vehicles.rent_cycle',
                'vh_vehicles.vendor_name',
                'vh_vehicles.meter_type',
                'vh_vehicles.opening_meter',
                'vh_vehicles.current_meter',
                'vh_vehicles.project_id',
                'vh_vehicles.assigned_driver_id',
                'vh_vehicles.rc_number',
                'vh_vehicles.insurance_expiry',
                'vh_vehicles.fitness_expiry',
                'vh_vehicles.puc_expiry',
                'vh_vehicles.status',
                'vh_vehicles.notes',
                'p.project_name',
                'drv.first_name as driver_first_name',
                'drv.last_name as driver_last_name',
                'drv.employee_code as driver_code',
            ]);

        return DataTables::of($query)
            ->addIndexColumn()
            ->filterColumn('vehicle_info', function ($q, $keyword) {
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('vh_vehicles.vehicle_number', 'like', "%{$keyword}%")
                        ->orWhere('vh_vehicles.vehicle_type', 'like', "%{$keyword}%")
                        ->orWhere('vh_vehicles.make_model', 'like', "%{$keyword}%")
                        ->orWhere('vh_vehicles.rc_number', 'like', "%{$keyword}%");
                });
            })
            ->addColumn('vehicle_info', function ($row) {
                $num = '<div class="fw-bold text-dark">' . e($row->vehicle_number) . '</div>';
                $subParts = array_filter([
                    $row->vehicle_type ? e($row->vehicle_type) : null,
                    $row->make_model ? e($row->make_model) : null,
                ]);
                $sub = !empty($subParts)
                    ? '<small class="text-muted d-block">' . implode(' &bull; ', $subParts) . '</small>'
                    : '';
                return $num . $sub;
            })
            ->addColumn('ownership_badge', function ($row) {
                $isRented = $row->ownership_type === VhVehicle::OWNERSHIP_RENTED;
                $badge = $isRented
                    ? '<span class="badge bg-info-subtle text-info border">Rented / Hired</span>'
                    : '<span class="badge bg-primary-subtle text-primary border">Owned</span>';

                $extra = '';
                if ($isRented && ($row->rent_amount !== null || $row->vendor_name)) {
                    $parts = [];
                    if ($row->vendor_name) {
                        $parts[] = e($row->vendor_name);
                    }
                    if ($row->rent_amount !== null) {
                        $cycle = $row->rent_cycle ? '/' . e($row->rent_cycle) : '';
                        $parts[] = '&#8377;' . number_format((float) $row->rent_amount, 0) . $cycle;
                    }
                    $extra = '<small class="text-muted d-block mt-1">' . implode(' &bull; ', $parts) . '</small>';
                }

                return $badge . $extra;
            })
            ->addColumn('meter_info', function ($row) {
                $unit = $row->meter_type === VhVehicle::METER_HRS ? 'HRS' : 'KM';
                $typeBadge = '<span class="badge bg-light text-dark border">' . e($unit) . '</span>';
                $val = '<div class="fw-semibold text-dark mt-1">' . number_format((float) $row->current_meter, 1) . ' ' . e($unit) . '</div>';
                return $typeBadge . $val;
            })
            ->addColumn('assignment_info', function ($row) {
                $site = $row->project_name
                    ? '<div class="small fw-semibold text-dark"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>' . e($row->project_name) . '</div>'
                    : '<div class="small text-muted">Unassigned Site</div>';

                $driverName = trim(($row->driver_first_name ?? '') . ' ' . ($row->driver_last_name ?? ''));
                $driver = $driverName !== ''
                    ? '<small class="text-muted d-block">' . ($row->driver_code ? '[' . e($row->driver_code) . '] ' : '') . e($driverName) . '</small>'
                    : '';

                return $site . $driver;
            })
            ->addColumn('expiry_info', function ($row) {
                $today = Carbon::today();
                $cutoff = $today->copy()->addDays(30);
                $dates = [
                    'INS' => $row->insurance_expiry,
                    'FIT' => $row->fitness_expiry,
                    'PUC' => $row->puc_expiry,
                ];

                $lines = [];
                foreach ($dates as $label => $dt) {
                    if (!$dt) {
                        continue;
                    }
                    $c = Carbon::parse($dt);
                    $cls = 'text-muted';
                    if ($c->lt($today)) {
                        $cls = 'text-danger fw-bold';
                    } elseif ($c->lte($cutoff)) {
                        $cls = 'text-warning fw-semibold';
                    }
                    $lines[] = '<small class="d-block ' . $cls . '">' . $label . ': ' . $c->format('d-M-Y') . '</small>';
                }

                return !empty($lines) ? implode('', $lines) : '<span class="text-muted small">-</span>';
            })
            ->addColumn('status_badge', function ($row) {
                $checked = (int) $row->status === 1 ? 'checked' : '';

                return '<div class="form-check form-switch d-flex justify-content-center align-items-center mb-0">'
                    . '<input class="form-check-input vehicle-status-toggle" type="checkbox" role="switch" '
                    . 'data-id="' . $row->id . '" ' . $checked . ' '
                    . 'aria-label="Toggle vehicle status" title="Toggle Status" '
                    . 'style="cursor:pointer; width:38px; height:20px;">'
                    . '</div>';
            })
            ->addColumn('action', function ($row) {
                $payload = [
                    'id'                 => $row->id,
                    'vehicle_number'     => $row->vehicle_number,
                    'vehicle_type'       => $row->vehicle_type,
                    'make_model'         => $row->make_model,
                    'ownership_type'     => $row->ownership_type,
                    'rent_amount'        => $row->rent_amount,
                    'rent_cycle'         => $row->rent_cycle,
                    'vendor_name'        => $row->vendor_name,
                    'meter_type'         => $row->meter_type,
                    'opening_meter'      => $row->opening_meter,
                    'current_meter'      => $row->current_meter,
                    'project_id'         => $row->project_id,
                    'assigned_driver_id' => $row->assigned_driver_id,
                    'rc_number'          => $row->rc_number,
                    'insurance_expiry'   => $row->insurance_expiry ? Carbon::parse($row->insurance_expiry)->format('Y-m-d') : '',
                    'fitness_expiry'     => $row->fitness_expiry ? Carbon::parse($row->fitness_expiry)->format('Y-m-d') : '',
                    'puc_expiry'         => $row->puc_expiry ? Carbon::parse($row->puc_expiry)->format('Y-m-d') : '',
                    'status'             => (int) $row->status,
                    'notes'              => $row->notes,
                ];

                $jsonAttr = e(json_encode($payload));

                return '<div class="d-flex align-items-center justify-content-center gap-1">'
                    . '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editVehicleBtn" '
                    . 'data-vehicle="' . $jsonAttr . '" title="Edit Vehicle" '
                    . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-pencil fs-6" aria-hidden="true"></i></button>'
                    . '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteVehicleBtn" '
                    . 'data-id="' . $row->id . '" title="Delete Vehicle" '
                    . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-trash fs-6" aria-hidden="true"></i></button>'
                    . '</div>';
            })
            ->rawColumns(['vehicle_info', 'ownership_badge', 'meter_info', 'assignment_info', 'expiry_info', 'status_badge', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $validated = $request->validate([
            'vehicle_number'     => [
                'required',
                'string',
                'max:50',
                Rule::unique('vh_vehicles', 'vehicle_number')->where('company_id', $companyId),
            ],
            'vehicle_type'       => ['required', 'string', 'max:60'],
            'make_model'         => ['nullable', 'string', 'max:100'],
            'ownership_type'     => ['required', Rule::in([VhVehicle::OWNERSHIP_OWNED, VhVehicle::OWNERSHIP_RENTED])],
            'rent_amount'        => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'rent_cycle'         => ['nullable', Rule::in(['daily', 'monthly'])],
            'vendor_name'        => ['nullable', 'string', 'max:120'],
            'meter_type'         => ['required', Rule::in([VhVehicle::METER_KM, VhVehicle::METER_HRS])],
            'opening_meter'      => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'current_meter'      => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'project_id'         => ['nullable', 'integer'],
            'assigned_driver_id' => ['nullable', 'integer'],
            'rc_number'          => ['nullable', 'string', 'max:60'],
            'insurance_expiry'   => ['nullable', 'date'],
            'fitness_expiry'     => ['nullable', 'date'],
            'puc_expiry'         => ['nullable', 'date'],
            'status'             => ['nullable', 'boolean'],
            'notes'              => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $opening = round((float) ($validated['opening_meter'] ?? 0), 2);
            $current = array_key_exists('current_meter', $validated) && $validated['current_meter'] !== null
                ? round((float) $validated['current_meter'], 2)
                : $opening;

            $isRented = $validated['ownership_type'] === VhVehicle::OWNERSHIP_RENTED;

            $vehicle = DB::transaction(function () use ($companyId, $validated, $opening, $current, $isRented) {
                return VhVehicle::create([
                    'company_id'         => $companyId,
                    'vehicle_number'     => strtoupper(trim($validated['vehicle_number'])),
                    'vehicle_type'       => trim($validated['vehicle_type']),
                    'make_model'         => isset($validated['make_model']) ? trim($validated['make_model']) : null,
                    'ownership_type'     => $validated['ownership_type'],
                    'rent_amount'        => $isRented && isset($validated['rent_amount']) ? round((float) $validated['rent_amount'], 2) : null,
                    'rent_cycle'         => $isRented ? ($validated['rent_cycle'] ?? null) : null,
                    'vendor_name'        => $isRented && isset($validated['vendor_name']) ? trim($validated['vendor_name']) : null,
                    'meter_type'         => $validated['meter_type'],
                    'opening_meter'      => $opening,
                    'current_meter'      => $current,
                    'project_id'         => $validated['project_id'] ?? null,
                    'assigned_driver_id' => $validated['assigned_driver_id'] ?? null,
                    'rc_number'          => isset($validated['rc_number']) ? trim($validated['rc_number']) : null,
                    'insurance_expiry'   => $validated['insurance_expiry'] ?? null,
                    'fitness_expiry'     => $validated['fitness_expiry'] ?? null,
                    'puc_expiry'         => $validated['puc_expiry'] ?? null,
                    'status'             => isset($validated['status']) ? (int) (bool) $validated['status'] : 1,
                    'notes'              => $validated['notes'] ?? null,
                ]);
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Vehicle added successfully.',
                'data'    => $vehicle,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to save vehicle.',
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $vehicle = VhVehicle::forCompany($companyId)->findOrFail($id);

        $validated = $request->validate([
            'vehicle_number'     => [
                'required',
                'string',
                'max:50',
                Rule::unique('vh_vehicles', 'vehicle_number')
                    ->where('company_id', $companyId)
                    ->ignore($vehicle->id),
            ],
            'vehicle_type'       => ['required', 'string', 'max:60'],
            'make_model'         => ['nullable', 'string', 'max:100'],
            'ownership_type'     => ['required', Rule::in([VhVehicle::OWNERSHIP_OWNED, VhVehicle::OWNERSHIP_RENTED])],
            'rent_amount'        => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'rent_cycle'         => ['nullable', Rule::in(['daily', 'monthly'])],
            'vendor_name'        => ['nullable', 'string', 'max:120'],
            'meter_type'         => ['required', Rule::in([VhVehicle::METER_KM, VhVehicle::METER_HRS])],
            'opening_meter'      => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'current_meter'      => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'project_id'         => ['nullable', 'integer'],
            'assigned_driver_id' => ['nullable', 'integer'],
            'rc_number'          => ['nullable', 'string', 'max:60'],
            'insurance_expiry'   => ['nullable', 'date'],
            'fitness_expiry'     => ['nullable', 'date'],
            'puc_expiry'         => ['nullable', 'date'],
            'status'             => ['nullable', 'boolean'],
            'notes'              => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $opening = array_key_exists('opening_meter', $validated) && $validated['opening_meter'] !== null
                ? round((float) $validated['opening_meter'], 2)
                : (float) $vehicle->opening_meter;

            $current = array_key_exists('current_meter', $validated) && $validated['current_meter'] !== null
                ? round((float) $validated['current_meter'], 2)
                : (float) $vehicle->current_meter;

            $isRented = $validated['ownership_type'] === VhVehicle::OWNERSHIP_RENTED;

            DB::transaction(function () use ($vehicle, $validated, $opening, $current, $isRented) {
                $vehicle->update([
                    'vehicle_number'     => strtoupper(trim($validated['vehicle_number'])),
                    'vehicle_type'       => trim($validated['vehicle_type']),
                    'make_model'         => isset($validated['make_model']) ? trim($validated['make_model']) : null,
                    'ownership_type'     => $validated['ownership_type'],
                    'rent_amount'        => $isRented && isset($validated['rent_amount']) ? round((float) $validated['rent_amount'], 2) : null,
                    'rent_cycle'         => $isRented ? ($validated['rent_cycle'] ?? null) : null,
                    'vendor_name'        => $isRented && isset($validated['vendor_name']) ? trim($validated['vendor_name']) : null,
                    'meter_type'         => $validated['meter_type'],
                    'opening_meter'      => $opening,
                    'current_meter'      => $current,
                    'project_id'         => $validated['project_id'] ?? null,
                    'assigned_driver_id' => $validated['assigned_driver_id'] ?? null,
                    'rc_number'          => isset($validated['rc_number']) ? trim($validated['rc_number']) : null,
                    'insurance_expiry'   => $validated['insurance_expiry'] ?? null,
                    'fitness_expiry'     => $validated['fitness_expiry'] ?? null,
                    'puc_expiry'         => $validated['puc_expiry'] ?? null,
                    'status'             => isset($validated['status']) ? (int) (bool) $validated['status'] : (int) $vehicle->status,
                    'notes'              => $validated['notes'] ?? null,
                ]);
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Vehicle updated successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update vehicle.',
            ], 500);
        }
    }

    public function toggleStatus(int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $vehicle = VhVehicle::forCompany($companyId)->findOrFail($id);
        $vehicle->update(['status' => (int) $vehicle->status === 1 ? 0 : 1]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Vehicle status updated.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $vehicle = VhVehicle::forCompany($companyId)->findOrFail($id);
        $vehicle->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Vehicle deleted successfully.',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $ownershipFilter = $request->input('ownership_type');
        $meterFilter = $request->input('meter_type');
        $statusFilter = $request->input('status');

        $vehicles = VhVehicle::query()
            ->leftJoin('projects as p', function ($join) use ($companyId) {
                $join->on('p.id', '=', 'vh_vehicles.project_id')
                    ->where('p.company_id', '=', $companyId);
            })
            ->leftJoin('users as drv', function ($join) use ($companyId) {
                $join->on('drv.id', '=', 'vh_vehicles.assigned_driver_id')
                    ->where('drv.company_id', '=', $companyId);
            })
            ->where('vh_vehicles.company_id', $companyId)
            ->when(in_array($ownershipFilter, [VhVehicle::OWNERSHIP_OWNED, VhVehicle::OWNERSHIP_RENTED], true), function ($q) use ($ownershipFilter) {
                $q->where('vh_vehicles.ownership_type', $ownershipFilter);
            })
            ->when(in_array($meterFilter, [VhVehicle::METER_KM, VhVehicle::METER_HRS], true), function ($q) use ($meterFilter) {
                $q->where('vh_vehicles.meter_type', $meterFilter);
            })
            ->when($statusFilter !== null && $statusFilter !== '', function ($q) use ($statusFilter) {
                $q->where('vh_vehicles.status', (int) $statusFilter);
            })
            ->orderBy('vh_vehicles.vehicle_number')
            ->select([
                'vh_vehicles.*',
                'p.project_name',
                'drv.first_name as driver_first_name',
                'drv.last_name as driver_last_name',
            ])
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('vh.pdf.vehicle_list', [
            'vehicles'     => $vehicles,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ]);

        return $pdf->download('Vehicles_List_' . date('Ymd_His') . '.pdf');
    }
}
