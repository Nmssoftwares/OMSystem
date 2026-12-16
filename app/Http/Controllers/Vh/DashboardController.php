<?php

namespace App\Http\Controllers\Vh;

use App\Http\Controllers\Controller;
use App\Models\VhAssignment;
use App\Models\VhExpense;
use App\Models\VhLog;
use App\Models\VhVehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $companyId = (int) auth()->user()->company_id;
        $today = Carbon::today();
        $expiryCutoff = $today->copy()->addDays(30);
        $monthStart = $today->copy()->startOfMonth()->toDateString();
        $monthEnd = $today->copy()->endOfMonth()->toDateString();

        $totalVehicles = 0;
        $activeVehicles = 0;
        $inactiveVehicles = 0;
        $ownedCount = 0;
        $rentedCount = 0;
        $kmVehiclesCount = 0;
        $hrsVehiclesCount = 0;
        $expiringDocsCount = 0;
        $activeAssignmentsCount = 0;
        $monthlyFuelCost = 0.0;
        $monthlyExpenseCost = 0.0;
        $expiringVehicles = collect();
        $recentLogs = collect();

        if (Schema::hasTable('vh_vehicles')) {
            $vehiclesQuery = VhVehicle::forCompany($companyId);

            $totalVehicles = (clone $vehiclesQuery)->count();
            $activeVehicles = (clone $vehiclesQuery)->active()->count();
            $inactiveVehicles = max(0, $totalVehicles - $activeVehicles);

            $ownedCount = (clone $vehiclesQuery)->where('ownership_type', VhVehicle::OWNERSHIP_OWNED)->count();
            $rentedCount = (clone $vehiclesQuery)->where('ownership_type', VhVehicle::OWNERSHIP_RENTED)->count();

            $kmVehiclesCount = (clone $vehiclesQuery)->where('meter_type', VhVehicle::METER_KM)->count();
            $hrsVehiclesCount = (clone $vehiclesQuery)->where('meter_type', VhVehicle::METER_HRS)->count();

            $expiringBase = (clone $vehiclesQuery)
                ->active()
                ->where(function ($q) use ($expiryCutoff) {
                    $q->where(function ($sub) use ($expiryCutoff) {
                        $sub->whereNotNull('insurance_expiry')->whereDate('insurance_expiry', '<=', $expiryCutoff);
                    })->orWhere(function ($sub) use ($expiryCutoff) {
                        $sub->whereNotNull('fitness_expiry')->whereDate('fitness_expiry', '<=', $expiryCutoff);
                    })->orWhere(function ($sub) use ($expiryCutoff) {
                        $sub->whereNotNull('puc_expiry')->whereDate('puc_expiry', '<=', $expiryCutoff);
                    });
                });

            $expiringDocsCount = (clone $expiringBase)->count();
            $expiringVehicles = (clone $expiringBase)
                ->orderBy('vehicle_number')
                ->limit(6)
                ->get(['id', 'vehicle_number', 'vehicle_type', 'insurance_expiry', 'fitness_expiry', 'puc_expiry']);
        }

        if (Schema::hasTable('vh_assignments')) {
            $activeAssignmentsCount = VhAssignment::forCompany($companyId)
                ->where('status', VhAssignment::STATUS_ACTIVE)
                ->count();
        }

        if (Schema::hasTable('vh_logs')) {
            $monthlyFuelCost = (float) VhLog::forCompany($companyId)
                ->whereBetween('log_date', [$monthStart, $monthEnd])
                ->sum('fuel_amount');

            $recentLogs = VhLog::query()
                ->join('vh_vehicles as v', function ($join) use ($companyId) {
                    $join->on('v.id', '=', 'vh_logs.vehicle_id')
                        ->where('v.company_id', '=', $companyId);
                })
                ->leftJoin('projects as p', function ($join) use ($companyId) {
                    $join->on('p.id', '=', 'vh_logs.project_id')
                        ->where('p.company_id', '=', $companyId);
                })
                ->where('vh_logs.company_id', $companyId)
                ->orderByDesc('vh_logs.log_date')
                ->orderByDesc('vh_logs.id')
                ->limit(6)
                ->select([
                    'vh_logs.log_date',
                    'vh_logs.meter_run',
                    'vh_logs.fuel_amount',
                    'v.vehicle_number',
                    'v.meter_type',
                    'p.project_name',
                ])
                ->get();
        }

        if (Schema::hasTable('vh_expenses')) {
            $monthlyExpenseCost = (float) VhExpense::forCompany($companyId)
                ->whereBetween('expense_date', [$monthStart, $monthEnd])
                ->sum('amount');
        }

        return view('vh.dashboard', [
            'title'                  => 'VH - Vehicle Management Dashboard',
            'monthLabel'             => $today->format('F Y'),
            'totalVehicles'          => $totalVehicles,
            'activeVehicles'         => $activeVehicles,
            'inactiveVehicles'       => $inactiveVehicles,
            'ownedCount'             => $ownedCount,
            'rentedCount'            => $rentedCount,
            'kmVehiclesCount'        => $kmVehiclesCount,
            'hrsVehiclesCount'       => $hrsVehiclesCount,
            'expiringDocsCount'      => $expiringDocsCount,
            'activeAssignmentsCount' => $activeAssignmentsCount,
            'monthlyFuelCost'        => round($monthlyFuelCost, 2),
            'monthlyExpenseCost'     => round($monthlyExpenseCost, 2),
            'expiringVehicles'       => $expiringVehicles,
            'recentLogs'             => $recentLogs,
        ]);
    }
}
