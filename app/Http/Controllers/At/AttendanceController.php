<?php

namespace App\Http\Controllers\At;

use App\Http\Controllers\Controller;
use App\Models\AtAttendance;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class AttendanceController extends Controller
{
    private const ADMIN_ROLE = 2;
    private const EMPLOYEE_ROLE = 3;

    /**
     * Allowed date bounds: [today - 30 days, today]
     */
    private function allowedDateBounds(): array
    {
        $maxDate = Carbon::today();
        $minDate = Carbon::today()->subDays(30);

        return [$minDate->toDateString(), $maxDate->toDateString()];
    }

    /**
     * Validate and normalize requested attendance date.
     */
    private function resolveValidDate(?string $inputDate): string
    {
        [$minDate, $maxDate] = $this->allowedDateBounds();

        if (empty($inputDate)) {
            return $maxDate;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $inputDate)->toDateString();
        } catch (\Throwable $e) {
            return $maxDate;
        }

        if ($parsed < $minDate || $parsed > $maxDate) {
            return $maxDate;
        }

        return $parsed;
    }

    private function getCompanyProjects(int $companyId)
    {
        return Project::where('company_id', $companyId)
            ->orderBy('project_name')
            ->get();
    }

    /**
     * View page: Date-wise attendance list (last 30 days up to today).
     */
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        [$minDate, $maxDate] = $this->allowedDateBounds();
        $selectedDate = $this->resolveValidDate($request->query('date'));

        $data = [
            'title'        => 'AT - Daily Attendance Management',
            'minDate'      => $minDate,
            'maxDate'      => $maxDate,
            'selectedDate' => $selectedDate,
            'statusMeta'   => AtAttendance::STATUS_META,
            'projects'     => $this->getCompanyProjects($companyId),
        ];

        return view('at.view_attendance', $data);
    }

    /**
     * Server-side DataTable for selected date's marked attendance.
     */
    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        [$minDate, $maxDate] = $this->allowedDateBounds();

        $date = $request->input('attendance_date');
        if (!empty($date)) {
            $request->validate([
                'attendance_date' => ['date_format:Y-m-d', "after_or_equal:{$minDate}", "before_or_equal:{$maxDate}"],
            ]);
        } else {
            $date = $maxDate;
        }

        $statusFilter = $request->input('attendance_code');
        $roleFilter = $request->input('role');
        $projectFilter = $request->input('project_id');

        // Includes active employees (role = 3) and admins (role = 2) of this company
        $query = AtAttendance::query()
            ->join('users as emp', function ($join) use ($companyId) {
                $join->on('emp.id', '=', 'at_attendances.user_id')
                    ->where('emp.company_id', '=', $companyId)
                    ->whereIn('emp.role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
                    ->where('emp.status', '=', 1);
            })
            ->leftJoin('users as marker', 'marker.id', '=', 'at_attendances.marked_by')
            ->leftJoin('projects as proj', function ($join) use ($companyId) {
                $join->on('proj.id', '=', 'at_attendances.project_id')
                    ->where('proj.company_id', '=', $companyId);
            })
            ->where('at_attendances.company_id', $companyId)
            ->whereDate('at_attendances.attendance_date', $date)
            ->when($statusFilter !== null && $statusFilter !== '', function ($q) use ($statusFilter) {
                $q->where('at_attendances.attendance_code', (int)$statusFilter);
            })
            ->when(in_array((int) $roleFilter, [self::ADMIN_ROLE, self::EMPLOYEE_ROLE], true), function ($q) use ($roleFilter) {
                $q->where('emp.role', (int)$roleFilter);
            })
            ->when($projectFilter !== null && $projectFilter !== '', function ($q) use ($projectFilter) {
                if ($projectFilter === 'none') {
                    $q->whereNull('at_attendances.project_id');
                } else {
                    $q->where('at_attendances.project_id', (int)$projectFilter);
                }
            })
            ->select([
                'at_attendances.id',
                'at_attendances.user_id',
                'at_attendances.project_id',
                'at_attendances.attendance_date',
                'at_attendances.attendance_code',
                'at_attendances.day_units',
                'at_attendances.remarks',
                'emp.first_name',
                'emp.last_name',
                'emp.employee_code',
                'emp.designation',
                'emp.role as emp_role',
                'proj.project_name',
                'marker.first_name as marker_first_name',
                'marker.last_name as marker_last_name',
            ]);

        $statusMeta = AtAttendance::STATUS_META;

        return DataTables::of($query)
            ->addIndexColumn()
            ->filterColumn('employee_name', function ($q, $keyword) {
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('emp.first_name', 'like', "\%{$keyword}%")
                        ->orWhere('emp.last_name', 'like', "%{$keyword}%")
                        ->orWhere('emp.employee_code', 'like', "%{$keyword}%")
                        ->orWhere('emp.designation', 'like', "%{$keyword}%");
                });
            })
            ->addColumn('employee_name', function ($row) {
                $name = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                $code = $row->employee_code
                    ? '<span class="badge bg-light text-dark border me-1">' . e($row->employee_code) . '</span>'
                    : '';
                $roleBadge = (int)$row->emp_role === self::ADMIN_ROLE
                    ? '<span class="badge bg-info-subtle text-info border ms-1">Admin</span>'
                    : '';
                $desig = $row->designation
                    ? '<small class="text-muted d-block">' . e($row->designation) . '</small>'
                    : '';

                return '<div class="fw-bold text-dark">' . $code . e($name ?: 'N/A') . $roleBadge . '</div>' . $desig;
            })
            ->addColumn('project_name', function ($row) {
                return !empty($row->project_name)
                    ? '<span class="badge bg-secondary-subtle text-dark border">' . e($row->project_name) . '</span>'
                    : '<span class="text-muted">-</span>';
            })
            ->addColumn('formatted_date', function ($row) {
                return $row->attendance_date ? Carbon::parse($row->attendance_date)->format('d-M-Y') : '-';
            })
            ->addColumn('status_badge', function ($row) use ($statusMeta) {
                $meta = $statusMeta[(int)$row->attendance_code] ?? [
                    'label' => 'Unknown',
                    'badge' => 'secondary',
                ];

                return '<span class="badge bg-' . e($meta['badge']) . '">' . e($meta['label']) . '</span>';
            })
            ->addColumn('day_units_col', function ($row) {
                return '<span class="fw-bold text-dark">' . number_format((float) $row->day_units, 1) . '</span>';
            })
            ->addColumn('marked_by_name', function ($row) {
                $markerName = trim(($row->marker_first_name ?? '') . ' ' . ($row->marker_last_name ?? ''));
                return $markerName !== '' ? e($markerName) : '-';
            })
            ->addColumn('remarks', function ($row) {
                return !empty($row->remarks) ? e($row->remarks) : '-';
            })
            ->addColumn('action', function ($row) {
                $editUrl = route('at.attendance.edit', $row->id);

                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<a href="' . $editUrl . '" class="btn btn-sm btn-outline-primary rounded-circle" title="Edit" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6"></i></a>';
                $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteAttendanceBtn" data-id="' . $row->id . '" title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6"></i></button>';
                $html .= '</div>';

                return $html;
            })
            ->rawColumns(['employee_name', 'project_name', 'status_badge', 'day_units_col', 'action'])
            ->make(true);
    }

    /**
     * Separate Add page:
     * - Mode 1 ($workers): Active employees/labourers only (role = 3, status = 1)
     * - Mode 2 ($selectableUsers): Active admins + employees (role IN [2, 3], status = 1)
     */
    public function create()
    {
        $companyId = auth()->user()->company_id;
        [$minDate, $maxDate] = $this->allowedDateBounds();

        // Mode 1: All Active Workers (role = 3 only)
        $workers = User::where('company_id', $companyId)
            ->where('role', self::EMPLOYEE_ROLE)
            ->where('status', 1)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'employee_code', 'phone', 'designation', 'role']);

        // Mode 2: Selected Workers (Admin role = 2 + Employees role = 3)
        $selectableUsers = User::where('company_id', $companyId)
            ->whereIn('role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
            ->where('status', 1)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'employee_code', 'phone', 'designation', 'role']);

        $workerOptionItems = $selectableUsers->map(function ($u) {
            $uName = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
            $roleTag = (int)$u->role === self::ADMIN_ROLE ? ' [Admin]' : '';
            $metaTag = !empty($u->employee_code)
                ? ' (' . $u->employee_code . ')'
                : (!empty($u->phone) ? ' (' . $u->phone . ')' : '');

            return [
                'id'    => $u->id,
                'label' => $uName . $roleTag . $metaTag,
            ];
        })->values();

        $statusOptionItems = collect(AtAttendance::STATUS_META)->map(function ($meta, $code) {
            return [
                'code'     => (int) $code,
                'label'    => $meta['label'],
                'units'    => number_format((float) $meta['units'], 1),
                'selected' => (int)$code === AtAttendance::CODE_PRESENT,
            ];
        })->values();

        $data = [
            'title'             => 'AT - Mark Daily Attendance',
            'minDate'           => $minDate,
            'maxDate'           => $maxDate,
            'workers'           => $workers,
            'selectableUsers'   => $selectableUsers,
            'workerOptionItems' => $workerOptionItems,
            'statusOptionItems' => $statusOptionItems,
            'statusMeta'        => AtAttendance::STATUS_META,
            'projects'          => $this->getCompanyProjects($companyId),
        ];

        return view('at.add_attendance', $data);
    }

    /**
     * Store / Upsert attendance entries (allows role = 2 & role = 3 of this company).
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        [$minDate, $maxDate] = $this->allowedDateBounds();
        $validCodes = array_keys(AtAttendance::STATUS_META);

        if (!$request->has('entries') && $request->has('records')) {
            $request->merge(['entries' => $request->input('records')]);
        }

        $validated = $request->validate([
            'attendance_date'           => ['required', 'date_format:Y-m-d', "after_or_equal:{$minDate}", "before_or_equal:{$maxDate}"],
            'project_id'                => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where(function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }),
            ],
            'entries'                   => ['required', 'array', 'min:1'],
            'entries.*.user_id'         => ['required', 'integer'],
            'entries.*.attendance_code' => ['required', 'integer', Rule::in($validCodes)],
            'entries.*.remarks'         => ['nullable', 'string', 'max:255'],
        ]);

        $date = $validated['attendance_date'];
        $projectId = !empty($validated['project_id']) ? (int) $validated['project_id'] : null;
        $markerId = auth()->id();
        $now = now();

        $submittedUserIds = collect($validated['entries'])->pluck('user_id')->unique()->values();
        $validCompanyUserIds = User::where('company_id', $companyId)
            ->whereIn('role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
            ->where('status', 1)
            ->whereIn('id', $submittedUserIds)
            ->pluck('id')
            ->flip();

        $rows = [];
        foreach ($validated['entries'] as $item) {
            $uid = (int) $item['user_id'];
            if (!$validCompanyUserIds->has($uid)) {
                continue;
            }

            $code = (int) $item['attendance_code'];
            $remark = isset($item['remarks']) ? trim((string) $item['remarks']) : null;

            $rows[] = [
                'company_id'      => $companyId,
                'user_id'         => $uid,
                'project_id'      => $projectId,
                'attendance_date' => $date,
                'attendance_code' => $code,
                'day_units'       => AtAttendance::unitsForCode($code),
                'remarks'         => $remark !== '' ? $remark : null,
                'marked_by'       => $markerId,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        if (empty($rows)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No valid active users found in request.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($rows) {
                AtAttendance::upsert(
                    $rows,
                    ['company_id', 'attendance_date', 'user_id'],
                    ['project_id', 'attendance_code', 'day_units', 'remarks', 'marked_by', 'updated_at']
                );
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Attendance saved successfully for ' . count($rows) . ' user(s).',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to save attendance: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Separate Edit page for a single attendance record.
     */
    public function edit(int $id)
    {
        $companyId = auth()->user()->company_id;
        [$minDate, $maxDate] = $this->allowedDateBounds();

        $attendance = AtAttendance::with('user:id,first_name,last_name,employee_code,designation,role')
            ->where('company_id', $companyId)
            ->findOrFail($id);

        $data = [
            'title'      => 'AT - Edit Attendance',
            'minDate'    => $minDate,
            'maxDate'    => $maxDate,
            'attendance' => $attendance,
            'statusMeta' => AtAttendance::STATUS_META,
            'projects'   => $this->getCompanyProjects($companyId),
        ];

        return view('at.edit_attendance', $data);
    }

    /**
     * Update a single attendance record within the allowed 30-day window.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        [$minDate, $maxDate] = $this->allowedDateBounds();
        $validCodes = array_keys(AtAttendance::STATUS_META);

        $attendance = AtAttendance::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'project_id'      => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where(function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }),
            ],
            'attendance_code' => ['required', 'integer', Rule::in($validCodes)],
            'remarks'         => ['nullable', 'string', 'max:255'],
        ]);

        $recordDate = $attendance->attendance_date ? $attendance->attendance_date->toDateString() : null;
        if (!$recordDate || $recordDate < $minDate || $recordDate > $maxDate) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Attendance entries older than 30 days cannot be edited.',
            ], 422);
        }

        $code = (int) $validated['attendance_code'];
        $remark = isset($validated['remarks']) ? trim((string) $validated['remarks']) : null;
        $projectId = array_key_exists('project_id', $validated)
            ? (!empty($validated['project_id']) ? (int) $validated['project_id'] : null)
            : $attendance->project_id;

        try {
            $attendance->update([
                'project_id'      => $projectId,
                'attendance_code' => $code,
                'day_units'       => AtAttendance::unitsForCode($code),
                'remarks'         => $remark !== '' ? $remark : null,
                'marked_by'       => auth()->id(),
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Attendance updated successfully.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update attendance: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a single attendance record.
     */
    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $attendance = AtAttendance::where('company_id', $companyId)->findOrFail($id);

        try {
            $attendance->delete();

            return response()->json([
                'status'  => 'success',
                'message' => 'Attendance record deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete attendance record: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Export date-wise attendance PDF using DomPDF.
     */
    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $date = $this->resolveValidDate($request->query('date'));
        $statusFilter = $request->query('attendance_code');
        $roleFilter = $request->query('role');
        $projectFilter = $request->query('project_id');

        $records = AtAttendance::query()
            ->join('users as emp', function ($join) use ($companyId) {
                $join->on('emp.id', '=', 'at_attendances.user_id')
                    ->where('emp.company_id', '=', $companyId)
                    ->whereIn('emp.role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
                    ->where('emp.status', '=', 1);
            })
            ->leftJoin('projects as proj', function ($join) use ($companyId) {
                $join->on('proj.id', '=', 'at_attendances.project_id')
                    ->where('proj.company_id', '=', $companyId);
            })
            ->where('at_attendances.company_id', $companyId)
            ->whereDate('at_attendances.attendance_date', $date)
            ->when($statusFilter !== null && $statusFilter !== '', function ($q) use ($statusFilter) {
                $q->where('at_attendances.attendance_code', (int) $statusFilter);
            })
            ->when(in_array((int) $roleFilter, [self::ADMIN_ROLE, self::EMPLOYEE_ROLE], true), function ($q) use ($roleFilter) {
                $q->where('emp.role', (int) $roleFilter);
            })
            ->when($projectFilter !== null && $projectFilter !== '', function ($q) use ($projectFilter) {
                if ($projectFilter === 'none') {
                    $q->whereNull('at_attendances.project_id');
                } else {
                    $q->where('at_attendances.project_id', (int) $projectFilter);
                }
            })
            ->select([
                'emp.first_name',
                'emp.last_name',
                'emp.employee_code',
                'emp.designation',
                'emp.role as emp_role',
                'proj.project_name',
                'at_attendances.attendance_code',
                'at_attendances.day_units',
                'at_attendances.remarks',
            ])
            ->orderBy('emp.first_name')
            ->get();

        $company = Company::find($companyId);

        $data = [
            'records'      => $records,
            'date'         => $date,
            'statusMeta'   => AtAttendance::STATUS_META,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = Pdf::loadView('at.pdf.attendance_list', $data);
        return $pdf->download('Attendance_' . $date . '_' . date('His') . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $date = $this->resolveValidDate($request->query('date'));
        $projectFilter = $request->query('project_id');

        $records = AtAttendance::query()
            ->join('users as emp', function ($join) use ($companyId) {
                $join->on('emp.id', '=', 'at_attendances.user_id')
                    ->where('emp.company_id', '=', $companyId)
                    ->whereIn('emp.role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
                    ->where('emp.status', '=', 1);
            })
            ->leftJoin('projects as proj', function ($join) use ($companyId) {
                $join->on('proj.id', '=', 'at_attendances.project_id')
                    ->where('proj.company_id', '=', $companyId);
            })
            ->where('at_attendances.company_id', $companyId)
            ->whereDate('at_attendances.attendance_date', $date)
            ->when($projectFilter !== null && $projectFilter !== '', function ($q) use ($projectFilter) {
                if ($projectFilter === 'none') {
                    $q->whereNull('at_attendances.project_id');
                } else {
                    $q->where('at_attendances.project_id', (int) $projectFilter);
                }
            })
            ->select([
                'emp.first_name',
                'emp.last_name',
                'emp.employee_code',
                'emp.designation',
                'emp.role as emp_role',
                'proj.project_name',
                'at_attendances.attendance_date',
                'at_attendances.attendance_code',
                'at_attendances.day_units',
                'at_attendances.remarks',
            ])
            ->orderBy('emp.first_name')
            ->get();

        $statusMeta = AtAttendance::STATUS_META;
        $filename = 'Attendance_' . $date . '_' . date('His') . '.csv';

        return response()->streamDownload(function () use ($records, $statusMeta) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['#', 'Code', 'Name', 'Type', 'Designation', 'Project / Site', 'Date', 'Status', 'Day Units', 'Remarks']);

            $totalUnits = 0;
            foreach ($records as $index => $row) {
                $code = (int) $row->attendance_code;
                $label = $statusMeta[$code]['label'] ?? 'Unknown';
                $units = (float) ($row->day_units ?? 0);
                $totalUnits += $units;
                $fullName = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                $type = (int) $row->emp_role === self::ADMIN_ROLE ? 'Admin' : 'Worker';
                $formattedDate = $row->attendance_date ? Carbon::parse($row->attendance_date)->format('d-M-Y') : '';

                fputcsv($handle, [
                    $index + 1,
                    $row->employee_code ?: '-',
                    $fullName ?: 'N/A',
                    $type,
                    $row->designation ?: '-',
                    $row->project_name ?: '-',
                    $formattedDate,
                    $label,
                    number_format($units, 1),
                    $row->remarks ?: '-',
                ]);
            }

            fputcsv($handle, ['', '', '', '', '', '', '', 'Total Day Units', number_format($totalUnits, 1), '']);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
