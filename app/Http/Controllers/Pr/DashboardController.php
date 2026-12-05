<?php

namespace App\Http\Controllers\Pr;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pc\PettyCashController;
use App\Models\AtAttendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    private const ADMIN_ROLE = 2;
    private const EMPLOYEE_ROLE = 3;

    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $maxMonth = Carbon::today()->format('Y-m');
        $selectedMonth = $request->query('month', $maxMonth);

        try {
            $monthCarbon = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        } catch (\Throwable $e) {
            $monthCarbon = Carbon::today()->startOfMonth();
        }

        if ($monthCarbon->gt(Carbon::today()->startOfMonth())) {
            $monthCarbon = Carbon::today()->startOfMonth();
        }

        $selectedMonth = $monthCarbon->format('Y-m');
        $startDate = $monthCarbon->copy()->startOfMonth()->toDateString();
        $endDate = $monthCarbon->copy()->endOfMonth()->toDateString();

        $staffUsers = User::where('company_id', $companyId)
            ->whereIn('role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
            ->where('status', 1)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'employee_code', 'designation', 'role', 'current_wage']);

        $staffIds = $staffUsers->pluck('id');
        $totalStaff = $staffUsers->count();
        $unratedStaffCount = $staffUsers->filter(fn($u) => (float) ($u->current_wage ?? 0) <= 0)->count();

        $unitsByUser = AtAttendance::where('company_id', $companyId)
            ->whereIn('user_id', $staffIds)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->selectRaw('user_id, COALESCE(SUM(day_units), 0) as total_units')
            ->groupBy('user_id')
            ->pluck('total_units', 'user_id');

        $totalMonthUnits = 0.0;
        $estimatedGrossPay = 0.0;

        $payrollPreview = $staffUsers->map(function ($user) use ($unitsByUser, &$totalMonthUnits, &$estimatedGrossPay) {
            $units = (float) ($unitsByUser[$user->id] ?? 0.0);
            $rate = (float) ($user->current_wage ?? 0.0);
            $gross = round($units * $rate, 2);

            $totalMonthUnits += $units;
            $estimatedGrossPay += $gross;

            return [
                'user'        => $user,
                'day_units'   => $units,
                'daily_rate'  => $rate,
                'gross_pay'   => $gross,
            ];
        })->take(10);

        $cashInHandBalance = PettyCashController::getCashInHandBalance((int) $companyId);

        return view('pr.dashboard', [
            'title'               => 'PR - Payroll Dashboard',
            'selectedMonth'       => $selectedMonth,
            'maxMonth'            => $maxMonth,
            'monthLabel'          => $monthCarbon->format('F Y'),
            'totalStaff'          => $totalStaff,
            'unratedStaffCount'   => $unratedStaffCount,
            'totalMonthUnits'     => $totalMonthUnits,
            'estimatedGrossPay'   => $estimatedGrossPay,
            'payrollPreview'      => $payrollPreview,
            'cashInHandBalance'   => $cashInHandBalance,
        ]);
    }
}
