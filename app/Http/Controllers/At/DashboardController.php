<?php

namespace App\Http\Controllers\At;

use App\Http\Controllers\Controller;
use App\Models\AtAttendance;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $companyId = auth()->user()->company_id;
        $today = Carbon::today()->toDateString();

        // Total active registered employees/labourers in this company
        $totalEmployees = User::where('company_id', $companyId)
            ->where('status', 1)
            ->count();

        // Today's marked present/half-day/OT count (attendance_code > 0)
        $todayPresentCount = AtAttendance::where('company_id', $companyId)
            ->whereDate('attendance_date', $today)
            ->where('attendance_code', '>', AtAttendance::CODE_ABSENT)
            ->count();

        // Today's total man-day units (includes 0.5, 1.0, 1.5, 2.0, 2.5)
        $todayDayUnits = AtAttendance::where('company_id', $companyId)
            ->whereDate('attendance_date', $today)
            ->sum('day_units');

        // Recent attendance entries (fast indexed query with eager-loaded user)
        $recentAttendances = AtAttendance::with('user:id,first_name,last_name,employee_code,designation')
            ->where('company_id', $companyId)
            ->orderByDesc('attendance_date')
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get();

        $data = [
            'title'             => 'AT - Attendance Dashboard',
            'today'             => $today,
            'totalEmployees'    => $totalEmployees,
            'todayPresentCount' => $todayPresentCount,
            'todayDayUnits'     => $todayDayUnits,
            'recentAttendances' => $recentAttendances,
            'statusMeta'        => AtAttendance::STATUS_META,
        ];

        return view('at.dashboard', $data);
    }
}
