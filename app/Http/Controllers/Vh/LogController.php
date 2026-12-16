<?php

namespace App\Http\Controllers\Vh;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use App\Models\VhLog;
use App\Models\VhVehicle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class LogController extends Controller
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

        $summary = VhLog::forCompany($companyId)
            ->selectRaw('
                COUNT(*) as total_logs,
                COALESCE(SUM(meter_run), 0) as total_run,
                COALESCE(SUM(fuel_liters), 0) as total_liters,
                COALESCE(SUM(fuel_amount), 0) as total_fuel_amount
            ')
            ->first();

        return view('vh.logs', [
            'title'    => 'VH - Running & Fuel Logs',
            'vehicles' => $vehicles,
            'projects' => $projects,
            'drivers'  => $drivers,
            'summary'  => $summary,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $vehicleFilter = $request->input('vehicle_id');
        $projectFilter = $request->input('project_id');
        $monthFilter = $request->input('month');

        $query = VhLog::query()
            ->join('vh_vehicles as v', function ($join) use ($companyId) {
                $join->on('v.id', '=', 'vh_logs.vehicle_id')
                    ->where('v.company_id', '=', $companyId);
            })
            ->leftJoin('projects as p', function ($join) use ($companyId) {
                $join->on('p.id', '=', 'vh_logs.project_id')
                    ->where('p.company_id', '=', $companyId);
            })
            ->leftJoin('users as drv', function ($join) use ($companyId) {
                $join->on('drv.id', '=', 'vh_logs.driver_id')
                    ->where('drv.company_id', '=', $companyId);
            })
            ->where('vh_logs.company_id', $companyId)
            ->when($vehicleFilter !== null && $vehicleFilter !== '', function ($q) use ($vehicleFilter) {
                $q->where('vh_logs.vehicle_id', (int) $vehicleFilter);
            })
            ->when($projectFilter !== null && $projectFilter !== '', function ($q) use ($projectFilter) {
                $q->where('vh_logs.project_id', (int) $projectFilter);
            })
            ->when($monthFilter && preg_match('/^\d{4}-\d{2}$/', $monthFilter), function ($q) use ($monthFilter) {
                $start = Carbon::createFromFormat('Y-m', $monthFilter)->startOfMonth()->toDateString();
                $end = Carbon::createFromFormat('Y-m', $monthFilter)->endOfMonth()->toDateString();
                $q->whereBetween('vh_logs.log_date', [$start, $end]);
            })
            ->select([
                'vh_logs.id',
                'vh_logs.vehicle_id',
                'vh_logs.project_id',
                'vh_logs.driver_id',
                'vh_logs.log_date',
                'vh_logs.start_meter',
                'vh_logs.end_meter',
                'vh_logs.meter_run',
                'vh_logs.fuel_liters',
                'vh_logs.fuel_rate',
                'vh_logs.fuel_amount',
                'vh_logs.fuel_type',
                'vh_logs.remarks',
                'v.vehicle_number',
                'v.vehicle_type',
                'v.meter_type',
                'p.project_name',
                'drv.first_name as driver_first_name',
                'drv.last_name as driver_last_name',
            ]);

        return DataTables::of($query)
            ->addColumn('date_formatted', function ($row) {
                return Carbon::parse($row->log_date)->format('d-M-Y');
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
            ->addColumn('meter_col', function ($row) {
                $unit = $row->meter_type === VhVehicle::METER_HRS ? 'HRS' : 'KM';
                return '<div class="small text-muted">' . number_format((float) $row->start_meter, 1) . ' &rarr; ' . number_format((float) $row->end_meter, 1) . '</div>'
                    . '<div class="fw-bold text-primary">' . number_format((float) $row->meter_run, 1) . ' ' . e($unit) . '</div>';
            })
            ->addColumn('fuel_col', function ($row) {
                $liters = $row->fuel_liters !== null ? number_format((float) $row->fuel_liters, 2) . ' L' : '-';
                $amt = '&#8377;' . number_format((float) $row->fuel_amount, 0);
                $ftype = $row->fuel_type ? ' <span class="badge bg-light text-dark border">' . e($row->fuel_type) . '</span>' : '';
                return '<div class="fw-semibold text-dark">' . $amt . $ftype . '</div>'
                    . '<small class="text-muted">' . $liters . '</small>';
            })
            ->addColumn('site_driver_col', function ($row) {
                $site = $row->project_name ? e($row->project_name) : 'Unassigned';
                $drv = trim(($row->driver_first_name ?? '') . ' ' . ($row->driver_last_name ?? ''));
                return '<div class="small fw-semibold text-dark">' . $site . '</div>'
                    . ($drv !== '' ? '<small class="text-muted">' . e($drv) . '</small>' : '');
            })
            ->addColumn('action', function ($row) {
                $payload = [
                    'id'          => $row->id,
                    'vehicle_id'  => $row->vehicle_id,
                    'project_id'  => $row->project_id,
                    'driver_id'   => $row->driver_id,
                    'log_date'    => Carbon::parse($row->log_date)->format('Y-m-d'),
                    'start_meter' => $row->start_meter,
                    'end_meter'   => $row->end_meter,
                    'fuel_liters' => $row->fuel_liters,
                    'fuel_rate'   => $row->fuel_rate,
                    'fuel_amount' => $row->fuel_amount,
                    'fuel_type'   => $row->fuel_type,
                    'remarks'     => $row->remarks,
                ];

                return '<div class="d-flex align-items-center justify-content-center gap-1">'
                    . '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editLogBtn" '
                    . 'data-log="' . e(json_encode($payload)) . '" title="Edit Log" '
                    . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-pencil fs-6" aria-hidden="true"></i></button>'
                    . '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteLogBtn" '
                    . 'data-id="' . $row->id . '" title="Delete Log" '
                    . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-trash fs-6" aria-hidden="true"></i></button>'
                    . '</div>';
            })
            ->rawColumns(['vehicle_col', 'meter_col', 'fuel_col', 'site_driver_col', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $userId = (int) auth()->id();

        $validated = $request->validate([
            'vehicle_id'  => [
                'required',
                'integer',
                Rule::exists('vh_vehicles', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'project_id'  => ['nullable', 'integer'],
            'driver_id'   => ['nullable', 'integer'],
            'log_date'    => ['required', 'date'],
            'start_meter' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'end_meter'   => ['required', 'numeric', 'gte:start_meter', 'max:99999999.99'],
            'fuel_liters' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'fuel_rate'   => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'fuel_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'fuel_type'   => ['nullable', 'string', 'max:30'],
            'remarks'     => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $start = round((float) $validated['start_meter'], 2);
            $end = round((float) $validated['end_meter'], 2);
            $run = round($end - $start, 2);

            $liters = isset($validated['fuel_liters']) && $validated['fuel_liters'] !== '' ? round((float) $validated['fuel_liters'], 2) : null;
            $rate = isset($validated['fuel_rate']) && $validated['fuel_rate'] !== '' ? round((float) $validated['fuel_rate'], 2) : null;
            $amount = isset($validated['fuel_amount']) && $validated['fuel_amount'] !== ''
                ? round((float) $validated['fuel_amount'], 2)
                : ($liters !== null && $rate !== null ? round($liters * $rate, 2) : 0.0);

            DB::transaction(function () use ($companyId, $userId, $validated, $start, $end, $run, $liters, $rate, $amount) {
                $vehicle = VhVehicle::forCompany($companyId)->lockForUpdate()->findOrFail((int) $validated['vehicle_id']);

                VhLog::create([
                    'company_id'  => $companyId,
                    'vehicle_id'  => $vehicle->id,
                    'project_id'  => $validated['project_id'] ?? $vehicle->project_id,
                    'driver_id'   => $validated['driver_id'] ?? $vehicle->assigned_driver_id,
                    'log_date'    => $validated['log_date'],
                    'start_meter' => $start,
                    'end_meter'   => $end,
                    'meter_run'   => $run,
                    'fuel_liters' => $liters,
                    'fuel_rate'   => $rate,
                    'fuel_amount' => $amount,
                    'fuel_type'   => $validated['fuel_type'] ?? null,
                    'remarks'     => $validated['remarks'] ?? null,
                    'created_by'  => $userId,
                ]);

                if ($end > (float) $vehicle->current_meter) {
                    $vehicle->update(['current_meter' => $end]);
                }
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Running & fuel log saved successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to save log.',
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $log = VhLog::forCompany($companyId)->findOrFail($id);

        $validated = $request->validate([
            'vehicle_id'  => [
                'required',
                'integer',
                Rule::exists('vh_vehicles', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'project_id'  => ['nullable', 'integer'],
            'driver_id'   => ['nullable', 'integer'],
            'log_date'    => ['required', 'date'],
            'start_meter' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'end_meter'   => ['required', 'numeric', 'gte:start_meter', 'max:99999999.99'],
            'fuel_liters' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'fuel_rate'   => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'fuel_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'fuel_type'   => ['nullable', 'string', 'max:30'],
            'remarks'     => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $start = round((float) $validated['start_meter'], 2);
            $end = round((float) $validated['end_meter'], 2);
            $run = round($end - $start, 2);

            $liters = isset($validated['fuel_liters']) && $validated['fuel_liters'] !== '' ? round((float) $validated['fuel_liters'], 2) : null;
            $rate = isset($validated['fuel_rate']) && $validated['fuel_rate'] !== '' ? round((float) $validated['fuel_rate'], 2) : null;
            $amount = isset($validated['fuel_amount']) && $validated['fuel_amount'] !== ''
                ? round((float) $validated['fuel_amount'], 2)
                : ($liters !== null && $rate !== null ? round($liters * $rate, 2) : 0.0);

            DB::transaction(function () use ($companyId, $log, $validated, $start, $end, $run, $liters, $rate, $amount) {
                $vehicle = VhVehicle::forCompany($companyId)->lockForUpdate()->findOrFail((int) $validated['vehicle_id']);

                $log->update([
                    'vehicle_id'  => $vehicle->id,
                    'project_id'  => $validated['project_id'] ?? null,
                    'driver_id'   => $validated['driver_id'] ?? null,
                    'log_date'    => $validated['log_date'],
                    'start_meter' => $start,
                    'end_meter'   => $end,
                    'meter_run'   => $run,
                    'fuel_liters' => $liters,
                    'fuel_rate'   => $rate,
                    'fuel_amount' => $amount,
                    'fuel_type'   => $validated['fuel_type'] ?? null,
                    'remarks'     => $validated['remarks'] ?? null,
                ]);

                $maxMeter = (float) VhLog::forCompany($companyId)
                    ->where('vehicle_id', $vehicle->id)
                    ->max('end_meter');

                $newCurrent = max((float) $vehicle->opening_meter, $maxMeter);
                $vehicle->update(['current_meter' => round($newCurrent, 2)]);
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Log updated successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update log.',
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $log = VhLog::forCompany($companyId)->findOrFail($id);

        try {
            DB::transaction(function () use ($companyId, $log) {
                $vehicleId = (int) $log->vehicle_id;
                $log->delete();

                $vehicle = VhVehicle::forCompany($companyId)->lockForUpdate()->find($vehicleId);
                if ($vehicle) {
                    $maxMeter = (float) VhLog::forCompany($companyId)
                        ->where('vehicle_id', $vehicle->id)
                        ->max('end_meter');
                    $vehicle->update(['current_meter' => round(max((float) $vehicle->opening_meter, $maxMeter), 2)]);
                }
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Log deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete log.',
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $vehicleFilter = $request->input('vehicle_id');
        $projectFilter = $request->input('project_id');
        $monthFilter = $request->input('month');

        $logs = VhLog::query()
            ->join('vh_vehicles as v', function ($join) use ($companyId) {
                $join->on('v.id', '=', 'vh_logs.vehicle_id')
                    ->where('v.company_id', '=', $companyId);
            })
            ->leftJoin('projects as p', function ($join) use ($companyId) {
                $join->on('p.id', '=', 'vh_logs.project_id')
                    ->where('p.company_id', '=', $companyId);
            })
            ->where('vh_logs.company_id', $companyId)
            ->when($vehicleFilter !== null && $vehicleFilter !== '', fn($q) => $q->where('vh_logs.vehicle_id', (int) $vehicleFilter))
            ->when($projectFilter !== null && $projectFilter !== '', fn($q) => $q->where('vh_logs.project_id', (int) $projectFilter))
            ->when($monthFilter && preg_match('/^\d{4}-\d{2}$/', $monthFilter), function ($q) use ($monthFilter) {
                $start = Carbon::createFromFormat('Y-m', $monthFilter)->startOfMonth()->toDateString();
                $end = Carbon::createFromFormat('Y-m', $monthFilter)->endOfMonth()->toDateString();
                $q->whereBetween('vh_logs.log_date', [$start, $end]);
            })
            ->orderByDesc('vh_logs.log_date')
            ->orderByDesc('vh_logs.id')
            ->select([
                'vh_logs.*',
                'v.vehicle_number',
                'v.meter_type',
                'p.project_name',
            ])
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('vh.pdf.logs_list', [
            'logs'         => $logs,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ]);

        return $pdf->download('Running_Fuel_Logs_' . date('Ymd_His') . '.pdf');
    }
}
