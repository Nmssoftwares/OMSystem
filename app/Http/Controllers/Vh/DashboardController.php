<?php

namespace App\Http\Controllers\Vh;

use App\Http\Controllers\Controller;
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
        $monthlyFuelCost = 0.0;
        $monthlyExpenseCost = 0.0;

        if (Schema::hasTable('vh_vehicles')) {
            $vehiclesQuery = VhVehicle::forCompany($companyId);

            $totalVehicles = (clone $vehiclesQuery)->count();
            $activeVehicles = (clone $vehiclesQuery)->active()->count();
            $inactiveVehicles = max(0, $totalVehicles - $activeVehicles);

            $ownedCount = (clone $vehiclesQuery)->where('ownership_type', VhVehicle::OWNERSHIP_OWNED)->count();
            $rentedCount = (clone $vehiclesQuery)->where('ownership_type', VhVehicle::OWNERSHIP_RENTED)->count();

            $kmVehiclesCount = (clone $vehiclesQuery)->where('meter_type', VhVehicle::METER_KM)->count();
            $hrsVehiclesCount = (clone $vehiclesQuery)->where('meter_type', VhVehicle::METER_HRS)->count();

            $expiringDocsCount = (clone $vehiclesQuery)
                ->active()
                ->where(function ($q) use ($expiryCutoff) {
                    $q->where(function ($sub) use ($expiryCutoff) {
                        $sub->whereNotNull('insurance_expiry')->whereDate('insurance_expiry', '<=', $expiryCutoff);
                    })->orWhere(function ($sub) use ($expiryCutoff) {
                        $sub->whereNotNull('fitness_expiry')->whereDate('fitness_expiry', '<=', $expiryCutoff);
                    })->orWhere(function ($sub) use ($expiryCutoff) {
                        $sub->whereNotNull('puc_expiry')->whereDate('puc_expiry', '<=', $expiryCutoff);
                    });
                })
                ->count();
        }

        if (Schema::hasTable('vh_logs')) {
            $monthlyFuelCost = (float) VhLog::forCompany($companyId)
                ->whereBetween('log_date', [$monthStart, $monthEnd])
                ->sum('fuel_amount');
        }

        if (Schema::hasTable('vh_expenses')) {
            $monthlyExpenseCost = (float) VhExpense::forCompany($companyId)
                ->whereBetween('expense_date', [$monthStart, $monthEnd])
                ->sum('amount');
        }

        return view('vh.dashboard', [
            'title'              => 'VH - Vehicle Management Dashboard',
            'monthLabel'         => $today->format('F Y'),
            'totalVehicles'      => $totalVehicles,
            'activeVehicles'     => $activeVehicles,
            'inactiveVehicles'   => $inactiveVehicles,
            'ownedCount'         => $ownedCount,
            'rentedCount'        => $rentedCount,
            'kmVehiclesCount'    => $kmVehiclesCount,
            'hrsVehiclesCount'   => $hrsVehiclesCount,
            'expiringDocsCount'  => $expiringDocsCount,
            'monthlyFuelCost'    => round($monthlyFuelCost, 2),
            'monthlyExpenseCost' => round($monthlyExpenseCost, 2),
        ]);
    }
}
