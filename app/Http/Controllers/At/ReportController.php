<?php

namespace App\Http\Controllers\At;

use App\Http\Controllers\Controller;
use App\Models\AtAttendance;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    private const ADMIN_ROLE = 2;
    private const EMPLOYEE_ROLE = 3;

    private const SHORT_CODES = [
        0 => 'A',
        1 => 'P',
        2 => 'HD',
        3 => 'OT1',
        4 => 'OT2',
        5 => 'OT3',
    ];

    /**
     * Resolve and clamp requested month (YYYY-MM) up to current month.
     */
    private function resolveMonth(?string $monthInput): Carbon
    {
        $maxMonth = Carbon::today()->startOfMonth();

        if (empty($monthInput)) {
            return $maxMonth;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth();
        } catch (\Throwable $e) {
            return $maxMonth;
        }

        return $parsed->gt($maxMonth) ? $maxMonth : $parsed;
    }

    /**
     * Build monthly calendar matrix data for active company users (role 2 & 3).
     */
    private function buildMonthlyData(int $companyId, Carbon $monthCarbon, ?int $projectId = null): array
    {
        $startDate = $monthCarbon->copy()->startOfMonth()->toDateString();
        $endDate = $monthCarbon->copy()->endOfMonth()->toDateString();
        $daysInMonth = $monthCarbon->daysInMonth;

        $usersQuery = User::where('company_id', $companyId)
            ->whereIn('role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
            ->where('status', 1);

        if ($projectId) {
            $usersQuery->whereIn('id', AtAttendance::where('company_id', $companyId)
                ->where('project_id', $projectId)
                ->whereBetween('attendance_date', [$startDate, $endDate])
                ->select('user_id'));
        }

        $users = $usersQuery
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'employee_code', 'designation', 'role']);

        $records = AtAttendance::where('company_id', $companyId)
            ->whereIn('user_id', $users->pluck('id'))
            ->when($projectId, fn ($query) => $query->where('project_id', $projectId))
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->get(['user_id', 'attendance_date', 'attendance_code', 'day_units', 'remarks']);

        $matrix = [];
        $userTotals = [];

        foreach ($records as $rec) {
            $uid = (int) $rec->user_id;
            $dayNum = (int) Carbon::parse($rec->attendance_date)->format('j');
            $units = (float) $rec->day_units;

            $matrix[$uid][$dayNum] = [
                'code'    => (int) $rec->attendance_code,
                'units'   => $units,
                'remarks' => $rec->remarks,
            ];

            $userTotals[$uid] = ($userTotals[$uid] ?? 0.0) + $units;
        }

        return [
            'users'       => $users,
            'matrix'      => $matrix,
            'userTotals'  => $userTotals,
            'daysInMonth' => $daysInMonth,
            'startDate'   => $startDate,
            'endDate'     => $endDate,
        ];
    }

    /**
     * Monthly Attendance Calendar Report Page.
     */
    public function monthlyCalendar(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $monthCarbon = $this->resolveMonth($request->query('month'));
        $projectId = $request->query('project_id');
        $projects = Project::where('company_id', $companyId)->where('status', 1)->orderBy('project_name')->get(['id', 'project_name']);
        abort_if($projectId && !$projects->contains('id', (int) $projectId), 404);
        $maxMonth = Carbon::today()->startOfMonth();

        $report = $this->buildMonthlyData($companyId, $monthCarbon, $projectId ? (int) $projectId : null);

        return view('at.monthly_calendar', [
            'title'         => 'AT - Monthly Attendance Calendar',
            'selectedMonth' => $monthCarbon->format('Y-m'),
            'selectedProjectId' => $projectId ? (int) $projectId : null,
            'projects' => $projects,
            'maxMonth'      => $maxMonth->format('Y-m'),
            'monthLabel'    => $monthCarbon->format('F Y'),
            'monthCarbon'   => $monthCarbon,
            'daysInMonth'   => $report['daysInMonth'],
            'users'         => $report['users'],
            'matrix'        => $report['matrix'],
            'userTotals'    => $report['userTotals'],
            'statusMeta'    => AtAttendance::STATUS_META,
            'shortCodes'    => self::SHORT_CODES,
        ]);
    }

    /**
     * Export Monthly Calendar Report as Excel-compatible CSV.
     */
    public function exportMonthlyExcel(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $monthCarbon = $this->resolveMonth($request->query('month'));
        $projectId = $request->query('project_id');
        abort_if($projectId && !Project::where('company_id', $companyId)->whereKey($projectId)->exists(), 404);
        $report = $this->buildMonthlyData($companyId, $monthCarbon, $projectId ? (int) $projectId : null);

        $daysInMonth = $report['daysInMonth'];
        $users = $report['users'];
        $matrix = $report['matrix'];
        $userTotals = $report['userTotals'];
        $shortCodes = self::SHORT_CODES;

        $filename = 'Monthly_Attendance_' . $monthCarbon->format('Y_m') . '_' . date('His') . '.csv';

        return response()->streamDownload(function () use ($daysInMonth, $users, $matrix, $userTotals, $shortCodes) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $headers = ['#', 'Code', 'Employee / User', 'Type', 'Designation'];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $headers[] = (string) $d;
            }
            $headers[] = 'Total Units';
            fputcsv($handle, $headers);

            $grandTotal = 0.0;

            foreach ($users as $idx => $user) {
                $uid = (int) $user->id;
                $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                $type = (int) $user->role === self::ADMIN_ROLE ? 'Admin' : 'Worker';
                $totalUnits = (float) ($userTotals[$uid] ?? 0.0);
                $grandTotal += $totalUnits;

                $row = [
                    $idx + 1,
                    $user->employee_code ?: '-',
                    $fullName ?: 'N/A',
                    $type,
                    $user->designation ?: '-',
                ];

                for ($d = 1; $d <= $daysInMonth; $d++) {
                    if (isset($matrix[$uid][$d])) {
                        $c = $matrix[$uid][$d]['code'];
                        $row[] = $shortCodes[$c] ?? (string) $c;
                    } else {
                        $row[] = '-';
                    }
                }

                $row[] = number_format($totalUnits, 1);
                fputcsv($handle, $row);
            }

            $footer = array_fill(0, 5 + $daysInMonth, '');
            $footer[4 + $daysInMonth] = 'Grand Total';
            $footer[] = number_format($grandTotal, 1);
            fputcsv($handle, $footer);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export Monthly Calendar Report as Landscape PDF using pdf.master_layout.
     */
    public function exportMonthlyPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $monthCarbon = $this->resolveMonth($request->query('month'));
        $projectId = $request->query('project_id');
        abort_if($projectId && !Project::where('company_id', $companyId)->whereKey($projectId)->exists(), 404);
        $report = $this->buildMonthlyData($companyId, $monthCarbon, $projectId ? (int) $projectId : null);
        $company = Company::find($companyId);

        $data = [
            'monthLabel'   => $monthCarbon->format('F Y'),
            'monthCarbon'  => $monthCarbon,
            'daysInMonth'  => $report['daysInMonth'],
            'users'        => $report['users'],
            'matrix'       => $report['matrix'],
            'userTotals'   => $report['userTotals'],
            'statusMeta'   => AtAttendance::STATUS_META,
            'shortCodes'   => self::SHORT_CODES,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = Pdf::loadView('at.pdf.monthly_calendar', $data)->setPaper('a4', 'landscape');
        return $pdf->download('Monthly_Attendance_' . $monthCarbon->format('Y_m') . '_' . date('His') . '.pdf');
    }
}
