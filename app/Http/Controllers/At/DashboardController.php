<?php

namespace App\Http\Controllers\At;

use App\Http\Controllers\Controller;
use App\Models\AtAttendance;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    private const ADMIN_ROLE = 2;
    private const EMPLOYEE_ROLE = 3;

    public function index()
    {
        $companyId = auth()->user()->company_id;
        $today = Carbon::today()->toDateString();

        // Active company staff eligible for attendance (role 2 = Admin, role 3 = Worker/Employee)
        $activeUserIds = User::where('company_id', $companyId)
            ->whereIn('role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
            ->where('status', 1)
            ->pluck('id');

        $totalEmployees = $activeUserIds->count();

        // Single query for today's attendance summary across eligible active users
        $todayStats = AtAttendance::where('company_id', $companyId)
            ->whereIn('user_id', $activeUserIds)
            ->whereDate('attendance_date', $today)
            ->selectRaw('
                COUNT(*) as marked_count,
                SUM(CASE WHEN attendance_code > ? THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN attendance_code = ? THEN 1 ELSE 0 END) as absent_count,
                COALESCE(SUM(day_units), 0) as total_units
            ', [AtAttendance::CODE_ABSENT, AtAttendance::CODE_ABSENT])
            ->first();

        $todayMarkedCount = (int) ($todayStats->marked_count ?? 0);
        $todayPresentCount = (int) ($todayStats->present_count ?? 0);
        $todayAbsentCount = (int) ($todayStats->absent_count ?? 0);
        $todayUnmarkedCount = max(0, $totalEmployees - $todayMarkedCount);
        $todayDayUnits = (float) ($todayStats->total_units ?? 0.0);

        return view('at.dashboard', [
            'title'              => 'AT - Attendance Dashboard',
            'totalEmployees'     => $totalEmployees,
            'todayPresentCount'  => $todayPresentCount,
            'todayAbsentCount'   => $todayAbsentCount,
            'todayUnmarkedCount' => $todayUnmarkedCount,
            'todayDayUnits'      => $todayDayUnits,
        ]);
    }
}
