<?php

namespace App\Http\Controllers\Pr;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserWageLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class WageRateController extends Controller
{
    private const ADMIN_ROLE = 2;
    private const EMPLOYEE_ROLE = 3;

    public function index()
    {
        $companyId = auth()->user()->company_id;

        $baseQuery = User::where('company_id', $companyId)
            ->whereIn('role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
            ->where('status', 1);

        $totalStaff = (clone $baseQuery)->count();
        $ratedCount = (clone $baseQuery)->where('current_wage', '>', 0)->count();
        $unratedCount = max(0, $totalStaff - $ratedCount);

        return view('pr.rates', [
            'title'        => 'PR - Staff Wage Rates',
            'totalStaff'   => $totalStaff,
            'ratedCount'   => $ratedCount,
            'unratedCount' => $unratedCount,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $roleFilter = $request->input('role');
        $rateFilter = $request->input('rate_status');

        $query = User::where('company_id', $companyId)
            ->whereIn('role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
            ->where('status', 1)
            ->when(in_array((int) $roleFilter, [self::ADMIN_ROLE, self::EMPLOYEE_ROLE], true), function ($q) use ($roleFilter) {
                $q->where('role', (int) $roleFilter);
            })
            ->when($rateFilter === 'set', function ($q) {
                $q->where('current_wage', '>', 0);
            })
            ->when($rateFilter === 'unset', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('current_wage')->orWhere('current_wage', '<=', 0);
                });
            })
            ->select([
                'id',
                'first_name',
                'last_name',
                'employee_code',
                'designation',
                'department',
                'role',
                'current_wage',
                'updated_at',
            ]);

        return DataTables::of($query)
            ->addIndexColumn()
            ->filterColumn('staff_name', function ($q, $keyword) {
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('first_name', 'like', "%{$keyword}%")
                        ->orWhere('last_name', 'like', "%{$keyword}%")
                        ->orWhere('employee_code', 'like', "%{$keyword}%")
                        ->orWhere('designation', 'like', "%{$keyword}%");
                });
            })
            ->addColumn('staff_name', function ($row) {
                $name = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                $code = $row->employee_code
                    ? '<span class="badge bg-light text-dark border me-1">' . e($row->employee_code) . '</span>'
                    : '';
                $roleBadge = (int) $row->role === self::ADMIN_ROLE
                    ? '<span class="badge bg-info-subtle text-info border ms-1">Admin</span>'
                    : '';

                return '<div class="fw-bold text-dark">' . $code . e($name ?: 'N/A') . $roleBadge . '</div>';
            })
            ->addColumn('designation_dept', function ($row) {
                $desig = $row->designation ? e($row->designation) : '-';
                $dept = $row->department ? '<small class="text-muted d-block">' . e($row->department) . '</small>' : '';
                return '<div>' . $desig . '</div>' . $dept;
            })
            ->addColumn('rate_badge', function ($row) {
                $rate = (float) ($row->current_wage ?? 0);
                if ($rate > 0) {
                    return '<span class="badge bg-success-subtle text-success border fw-semibold">Rate Configured</span>';
                }
                return '<span class="badge bg-warning-subtle text-warning border fw-semibold">Not Set (0)</span>';
            })
            ->addColumn('current_wage_formatted', function ($row) {
                $rate = (float) ($row->current_wage ?? 0);
                return '<span class="fw-bold text-dark">&#8377;' . number_format($rate, 0) . '</span>';
            })
            ->addColumn('action', function ($row) {
                $fullName = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                $rate = (int) round((float) ($row->current_wage ?? 0));

                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editRateBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-name="' . e($fullName ?: 'N/A') . '" '
                    . 'data-code="' . e($row->employee_code ?? '') . '" '
                    . 'data-rate="' . $rate . '" '
                    . 'title="Update Daily Wage" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-pencil fs-6"></i></button>';

                $html .= '<button type="button" class="btn btn-sm btn-outline-info rounded-circle viewWageHistoryBtn" '
                    . 'data-userid="' . $row->id . '" '
                    . 'data-name="' . e($fullName ?: 'N/A') . '" '
                    . 'data-bs-toggle="modal" data-bs-target="#wageHistoryModal" '
                    . 'title="Daily Wage Audit Logs" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                    . '<i class="bi bi-clock-history fs-6"></i></button>';
                $html .= '</div>';

                return $html;
            })
            ->rawColumns(['staff_name', 'designation_dept', 'rate_badge', 'current_wage_formatted', 'action'])
            ->make(true);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'current_wage' => ['required', 'integer', 'min:1', 'max:999999'],
        ]);

        $user = User::where('company_id', $companyId)
            ->whereIn('role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
            ->where('status', 1)
            ->findOrFail($id);

        $oldWage = (float) ($user->current_wage ?? 0);
        $newWage = (float) $validated['current_wage'];

        try {
            if ($oldWage !== $newWage) {
                $user->update([
                    'current_wage' => $newWage,
                ]);

                UserWageLog::create([
                    'user_id'    => $user->id,
                    'company_id' => $companyId,
                    'old_wage'   => $oldWage,
                    'new_wage'   => $newWage,
                    'changed_by' => auth()->id(),
                ]);
            }

            return response()->json([
                'status'       => 'success',
                'message'      => 'Daily wage rate updated to ₹' . number_format($newWage, 0) . '.',
                'current_wage' => number_format($newWage, 0),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update wage rate: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function bulkUpdate(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $markerId = auth()->id();
        $now = now();

        $validated = $request->validate([
            'user_ids'     => ['required', 'array', 'min:1'],
            'user_ids.*'   => ['integer'],
            'current_wage' => ['required', 'integer', 'min:1', 'max:999999'],
        ]);

        $newWage = (float) $validated['current_wage'];

        $users = User::where('company_id', $companyId)
            ->whereIn('role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
            ->where('status', 1)
            ->whereIn('id', $validated['user_ids'])
            ->get(['id', 'current_wage']);

        $updatedCount = 0;
        $logs = [];

        foreach ($users as $u) {
            $oldWage = (float) ($u->current_wage ?? 0);
            if ($oldWage !== $newWage) {
                $u->update(['current_wage' => $newWage]);
                $updatedCount++;
                $logs[] = [
                    'user_id'    => $u->id,
                    'company_id' => $companyId,
                    'old_wage'   => $oldWage,
                    'new_wage'   => $newWage,
                    'changed_by' => $markerId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($logs)) {
            UserWageLog::insert($logs);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Updated daily wage rate (₹' . number_format($newWage, 0) . ') for ' . $updatedCount . ' staff member(s).',
        ]);
    }

    public function getLogs(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $userId = (int) $request->input('user_id');

        $logs = UserWageLog::with('admin:id,first_name,last_name')
            ->where('company_id', $companyId)
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'status' => 'success',
            'logs'   => $logs,
        ]);
    }
}
