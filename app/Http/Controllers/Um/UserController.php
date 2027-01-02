<?php

namespace App\Http\Controllers\Um;

use App\Http\Controllers\Controller;
use App\Models\AssignModule;
use App\Models\Company;
use App\Models\Module;
use App\Models\PettyCashUserSettlement;
use App\Models\User;
use App\Models\UserModule;
use App\Models\UserWageLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
   public function index(Request $request)
   {
      $data['title'] = 'UM - Users Management';
      $data['role'] = 3;

      return view('um.view_user', $data);
   }

   public function admin(Request $request)
   {
      $data['title'] = 'UM - Admins Management';
      $data['role'] = 2;

      return view('um.view_user', $data);
   }

   public function datatable(Request $request)
   {
      $role = (int) $request->get('role', 3);
      $companyId = (int) Auth::user()->company_id;

      $latestSettlementIds = DB::table('petty_cash_user_settlements')
         ->select(DB::raw('MAX(id) as id'))
         ->where('company_id', $companyId)
         ->groupBy('user_id');

      $latestSettlements = DB::table('petty_cash_user_settlements as pcus')
         ->joinSub($latestSettlementIds, 'latest_pcus', function ($join) {
            $join->on('pcus.id', '=', 'latest_pcus.id');
         })
         ->select([
            'pcus.user_id',
            'pcus.settlement_amount',
            'pcus.adjustment_type',
            'pcus.settlement_date',
         ]);

      $users = User::with('company')
         ->leftJoinSub($latestSettlements, 'latest_settlement', function ($join) {
            $join->on('users.id', '=', 'latest_settlement.user_id');
         })
         ->where('users.company_id', $companyId)
         ->where('users.role', $role)
         ->select([
            'users.*',
            'latest_settlement.settlement_amount as settled_amount',
            'latest_settlement.adjustment_type as settled_adjustment_type',
            'latest_settlement.settlement_date as settled_date',
         ]);

      return DataTables::of($users)
         ->addColumn('user_details', function ($row) {
            $name = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')) ?: ($row->name ?? 'N/A');
            $hasProfileImage = $row->profile_image && is_file(public_path($row->profile_image));

            if ($hasProfileImage) {
               $avatarHtml = '<img src="' . asset($row->profile_image) . '" alt="' . e($name) . '" class="rounded-circle" style="width:38px; height:38px; object-fit:cover; flex-shrink:0;">';
            } else {
               $avatarHtml = '<div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold" style="width:38px; height:38px; font-size:15px; flex-shrink:0;">
                  ' . strtoupper(substr($name, 0, 1)) . '
               </div>';
            }

            return '<div class="d-flex align-items-center gap-3">
               ' . $avatarHtml . '
               <div>
                  <div class="fw-bold text-dark">' . e($name) . '</div>
                  <small class="text-muted">' . e($row->email) . '</small>
               </div>
            </div>';
         })
         ->addColumn('company_name', function ($row) {
            return $row->company ? '<span class="fw-semibold text-dark"><i class="bi bi-building me-1 text-primary"></i>' . e($row->company->company_name) . '</span>' : '<span class="text-muted">N/A</span>';
         })
         ->addColumn('contact_info', function ($row) {
            return '<span class="small text-muted">' . e($row->phone ?? 'No Contact') . '</span>';
         })
         ->addColumn('daily_wage', function ($row) {
            return '<span class="fw-bold text-success">₹ ' . number_format($row->current_wage ?? 0, 0) . '</span>';
         })
         ->addColumn('settled_amount', function ($row) {
            if ($row->settled_amount === null) {
               return '<span class="text-muted small">—</span>';
            }

            $amount = (float) $row->settled_amount;
            $type = (int) ($row->settled_adjustment_type ?? PettyCashUserSettlement::TYPE_CREDIT);
            $isDebit = $type === PettyCashUserSettlement::TYPE_DEBIT;
            $badgeClass = $isDebit ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary';
            $sign = $isDebit ? 'Debit (-)' : 'Credit (+)';

            return '<div class="d-flex flex-column align-items-center">
               <span class="fw-bold text-dark">₹ ' . number_format($amount, 2) . '</span>
               <span class="badge ' . $badgeClass . '" style="font-size:10px;">' . $sign . '</span>
            </div>';
         })
         ->addColumn('status_badge', function ($row) {
            $checked = (int) $row->status === 1 ? 'checked' : '';
            return '<div class="form-check form-switch d-flex justify-content-center align-items-center mb-0">
               <input class="form-check-input status-toggle" type="checkbox" data-id="' . $row->id . '" ' . $checked . ' style="cursor:pointer; width:38px; height:20px;">
            </div>';
         })
         ->addColumn('action', function ($row) {
            $displayName = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')) ?: ($row->name ?? 'User');
            $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
            $html .= '<a href="' . route('um.users.edit', $row->id) . '" class="btn btn-sm btn-outline-primary rounded-circle" title="Edit Account" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6"></i></a>';
            $html .= '<button type="button" class="btn btn-sm btn-outline-success rounded-circle changePasswordBtn" data-userid="' . $row->id . '" data-bs-toggle="modal" data-bs-target="#changePasswordModal" title="Reset Password" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-key fs-6"></i></button>';
            $html .= '<button type="button" class="btn btn-sm btn-outline-warning rounded-circle updateWageBtn" data-userid="' . $row->id . '" data-wage="' . (int) ($row->current_wage ?? 0) . '" data-bs-toggle="modal" data-bs-target="#updateWageModal" title="Update Daily Wage" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-currency-rupee fs-6"></i></button>';
            $html .= '<button type="button" class="btn btn-sm btn-outline-info rounded-circle viewWageHistoryBtn" data-userid="' . $row->id . '" data-bs-toggle="modal" data-bs-target="#wageHistoryModal" title="Wage History Logs" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-clock-history fs-6"></i></button>';
            if ((int) $row->role === 2) {
               $html .= '<button type="button" class="btn btn-sm btn-outline-secondary rounded-circle manageModulesBtn" data-userid="' . $row->id . '" data-bs-toggle="modal" data-bs-target="#manageModulesModal" title="Manage Modules" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-gear fs-6"></i></button>';
            }
            $html .= '<button type="button" class="btn btn-sm btn-outline-dark rounded-circle settleUserBtn" data-userid="' . $row->id . '" data-name="' . e($displayName) . '" data-wage="' . (float) ($row->current_wage ?? 0) . '" data-bs-toggle="modal" data-bs-target="#settleUserModal" title="Settle Account" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-check2-circle fs-6"></i></button>';
            $html .= '</div>';
            return $html;
         })
         ->rawColumns(['user_details', 'company_name', 'contact_info', 'daily_wage', 'settled_amount', 'status_badge', 'action'])
         ->make(true);
   }

   public function create(Request $request)
   {
      $data['title'] = 'UM - Add New User / Admin';
      $data['role'] = $request->get('role', 3);

      $companyId = Auth::user()->company_id;

      $assignedModuleIds = AssignModule::where('company_id', $companyId)->pluck('module_id');
      $data['groupedModules'] = Module::whereIn('id', $assignedModuleIds)
         ->where('status', 1)
         ->orderBy('group_order')
         ->get()
         ->groupBy('group_name');

      return view('um.add_user', $data);
   }

   public function store(Request $request): JsonResponse
   {
      if ($request->filled('phone')) {
         $cleanPhone = preg_replace('/\D/', '', $request->phone);
         if (strlen($cleanPhone) >= 10) {
            $formattedPhone = substr($cleanPhone, 0, 3) . '-' . substr($cleanPhone, 3, 3) . '-' . substr($cleanPhone, 6, 4);
            $request->merge(['phone' => $formattedPhone]);
         }
      }

      $request->validate([
         'first_name'   => 'required|string|max:255',
         'email'        => 'required|email|unique:users,email',
         'phone'        => 'required|string|max:20|unique:users,phone',
         'password'     => 'required|min:6',
         'role'         => 'required|in:2,3',
         'current_wage' => 'nullable|numeric|min:0',
         'modules'      => 'nullable|array',
         'modules.*'    => 'exists:modules,id',
      ]);

      $companyId = Auth::user()->company_id;
      $wage = $request->current_wage ?? 0;
      $role = (int) $request->role;

      $user = User::create([
         'first_name'   => $request->first_name,
         'last_name'    => $request->last_name,
         'email'        => $request->email,
         'password'     => Hash::make($request->password),
         'company_id'   => $companyId,
         'role'         => $role,
         'phone'        => $request->phone,
         'gender'       => $request->gender,
         'current_wage' => $wage,
         'status'       => 1,
      ]);

      if ($wage > 0) {
         UserWageLog::create([
            'user_id'    => $user->id,
            'company_id' => $companyId,
            'old_wage'   => 0.00,
            'new_wage'   => $wage,
            'changed_by' => Auth::id(),
         ]);
      }

      if ($role === 2 && $request->has('modules') && is_array($request->modules)) {
         foreach ($request->modules as $moduleId) {
            UserModule::create([
               'company_id' => $companyId,
               'user_id'    => $user->id,
               'module_id'  => $moduleId,
            ]);
         }
      }

      return response()->json([
         'status'  => 'success',
         'message' => $role === 2
            ? 'Admin account, wage and modules assigned successfully.'
            : 'User account and wage created successfully.',
      ]);
   }

   public function edit(int|string $id)
   {
      $companyId = Auth::user()->company_id;
      $data['title'] = 'UM - Edit User / Admin';
      $data['user'] = User::where('company_id', $companyId)->findOrFail($id);

      return view('um.edit_user', $data);
   }

   public function update(Request $request, int|string $id): JsonResponse
   {
      $companyId = Auth::user()->company_id;
      $user = User::where('company_id', $companyId)->findOrFail($id);

      if ($request->filled('phone')) {
         $cleanPhone = preg_replace('/\D/', '', $request->phone);
         if (strlen($cleanPhone) >= 10) {
            $formattedPhone = substr($cleanPhone, 0, 3) . '-' . substr($cleanPhone, 3, 3) . '-' . substr($cleanPhone, 6, 4);
            $request->merge(['phone' => $formattedPhone]);
         }
      }

      $request->validate([
         'first_name' => 'required|string|max:255',
         'email'      => 'required|email|unique:users,email,' . $id,
         'phone'      => 'required|string|max:20|unique:users,phone,' . $id,
         'role'       => 'required|in:2,3',
      ]);

      try {
         $newRole = (int) $request->role;

         $user->first_name = $request->first_name;
         $user->last_name = $request->last_name;
         $user->email = $request->email;
         if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
         }
         $user->role = $newRole;
         $user->phone = $request->phone;
         $user->gender = $request->gender;
         $user->save();

         if ($newRole === 3) {
            UserModule::where('company_id', $companyId)
               ->where('user_id', $user->id)
               ->delete();
         }

         return response()->json([
            'status'  => 'success',
            'message' => 'User details updated successfully.',
         ]);
      } catch (\Throwable $e) {
         return response()->json([
            'status'  => 'error',
            'message' => 'Failed to update user: ' . $e->getMessage()
         ], 500);
      }
   }

   public function updateWage(Request $request): JsonResponse
   {
      $request->validate([
         'user_id'      => 'required|integer|exists:users,id',
         'current_wage' => 'required|numeric|min:0',
      ]);

      $companyId = Auth::user()->company_id;
      $user = User::where('company_id', $companyId)->findOrFail($request->user_id);

      $oldWage = $user->current_wage ?? 0;
      $newWage = $request->current_wage;

      if ((float) $oldWage !== (float) $newWage) {
         $user->current_wage = $newWage;
         $user->save();

         UserWageLog::create([
            'user_id'    => $user->id,
            'company_id' => $companyId,
            'old_wage'   => $oldWage,
            'new_wage'   => $newWage,
            'changed_by' => Auth::id(),
         ]);
      }

      return response()->json([
         'status'  => 'success',
         'message' => 'Daily wage updated successfully.',
      ]);
   }

   public function getWageLogs(Request $request): JsonResponse
   {
      $companyId = Auth::user()->company_id;
      $userId = $request->user_id;

      $logs = UserWageLog::with('admin')
         ->where('company_id', $companyId)
         ->where('user_id', $userId)
         ->orderBy('created_at', 'desc')
         ->get();

      return response()->json([
         'status' => 'success',
         'logs'   => $logs,
      ]);
   }

   public function settlementPreview(Request $request): JsonResponse
   {
      $now     = now('Asia/Kolkata');
      $today   = $now->toDateString();
      $minDate = $now->copy()->subDays(30)->toDateString();

      $validated = $request->validate([
         'user_id'              => 'required|integer|exists:users,id',
         'last_attendance_date' => "nullable|date|after_or_equal:{$minDate}|before_or_equal:{$today}",
         'last_petty_cash_date' => "nullable|date|after_or_equal:{$minDate}|before_or_equal:{$today}",
      ]);

      $companyId = (int) Auth::user()->company_id;
      $user = User::where('company_id', $companyId)->findOrFail((int) $validated['user_id']);

      $attendanceToDate = $validated['last_attendance_date'] ?: $today;
      $pettyCashToDate  = $validated['last_petty_cash_date'] ?: $today;

      $lastSettlement = DB::table('petty_cash_user_settlements')
         ->where('company_id', $companyId)
         ->where('user_id', $user->id)
         ->orderByDesc('settlement_date')
         ->orderByDesc('id')
         ->first();

      $rangeStartDate = $lastSettlement?->settlement_date
         ? substr((string) $lastSettlement->settlement_date, 0, 10)
         : $minDate;

      if ($rangeStartDate < $minDate) {
         $rangeStartDate = $minDate;
      }

      $lastSettlementAmount = $lastSettlement ? (float) $lastSettlement->settlement_amount : 0.0;
      $lastAdjustmentType   = $lastSettlement ? (int) $lastSettlement->adjustment_type : PettyCashUserSettlement::TYPE_CREDIT;

      $currentWage = (float) ($user->current_wage ?? 0);

      $attendances = DB::table('at_attendances')
         ->where('company_id', $companyId)
         ->where('user_id', $user->id)
         ->where('settled', 0)
         ->whereDate('attendance_date', '<=', $attendanceToDate)
         ->orderBy('attendance_date')
         ->get(['attendance_date', 'day_units']);

      $monthWiseAttendance = $attendances
         ->groupBy(fn($row) => Carbon::parse($row->attendance_date)->format('Y-m'))
         ->map(function ($rows, $ym) use ($currentWage) {
            $units  = round((float) $rows->sum(fn($r) => (float) ($r->day_units ?? 0)), 2);
            $amount = round($units * $currentWage, 2);

            return [
               'month_key'    => $ym,
               'month_label'  => Carbon::createFromFormat('Y-m', $ym)->format('F Y'),
               'day_units'    => $units,
               'current_wage' => $currentWage,
               'amount'       => $amount,
            ];
         })
         ->values();

      $totalAttendanceUnits  = round((float) $monthWiseAttendance->sum('day_units'), 2);
      $totalAttendanceAmount = round((float) $monthWiseAttendance->sum('amount'), 2);

      $suggestedAdjustmentType = PettyCashUserSettlement::TYPE_CREDIT;

      return response()->json([
         'status' => 'success',
         'user' => [
            'id'           => $user->id,
            'name'         => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'N/A'),
            'email'        => $user->email,
            'current_wage' => $currentWage,
         ],
         'dates' => [
            'min_date'             => $minDate,
            'today'                => $today,
            'range_start_date'     => $rangeStartDate,
            'last_attendance_date' => $attendanceToDate,
            'last_petty_cash_date' => $pettyCashToDate,
            'used_30_day_fallback' => $lastSettlement === null,
         ],
         'last_settlement' => [
            'exists'          => $lastSettlement !== null,
            'settlement_date' => $lastSettlement ? substr((string) $lastSettlement->settlement_date, 0, 10) : null,
            'amount'          => $lastSettlementAmount,
            'adjustment_type' => $lastAdjustmentType,
         ],
         'summary' => [
            'total_day_units'         => $totalAttendanceUnits,
            'total_attendance_amount' => $totalAttendanceAmount,
            'suggested_adjustment'    => $suggestedAdjustmentType,
         ],
         'month_wise_attendance' => $monthWiseAttendance,
      ]);
   }

   public function updateSettlementWage(Request $request): JsonResponse
   {
      $validated = $request->validate([
         'user_id'      => 'required|integer|exists:users,id',
         'current_wage' => 'required|numeric|min:0',
      ]);

      $companyId = (int) Auth::user()->company_id;
      $user = User::where('company_id', $companyId)->findOrFail((int) $validated['user_id']);

      $oldWage = (float) ($user->current_wage ?? 0);
      $newWage = round((float) $validated['current_wage'], 2);
      $logged  = false;

      DB::transaction(function () use ($user, $companyId, $oldWage, $newWage, &$logged) {
         if ($oldWage !== $newWage) {
            $user->current_wage = $newWage;
            $user->save();

            UserWageLog::create([
               'user_id'    => $user->id,
               'company_id' => $companyId,
               'old_wage'   => $oldWage,
               'new_wage'   => $newWage,
               'changed_by' => Auth::id(),
            ]);

            $logged = true;
         }
      });

      return response()->json([
         'status'       => 'success',
         'wage_updated' => $logged,
         'old_wage'     => $oldWage,
         'new_wage'     => $newWage,
         'message'      => $logged
            ? 'Daily wage updated and logged in wage history.'
            : 'Daily wage unchanged.',
      ]);
   }

   public function confirmSettlement(Request $request): JsonResponse
   {
      $now     = now('Asia/Kolkata');
      $today   = $now->toDateString();
      $minDate = $now->copy()->subDays(30)->toDateString();

      $validated = $request->validate([
         'user_id'              => 'required|integer|exists:users,id',
         'last_attendance_date' => "required|date|after_or_equal:{$minDate}|before_or_equal:{$today}",
         'last_petty_cash_date' => "required|date|after_or_equal:{$minDate}|before_or_equal:{$today}",
         'settlement_amount'    => 'required|numeric|min:0',
         'adjustment_type'      => 'required|integer|in:1,2',
         'settlement_date'      => "nullable|date|after_or_equal:{$minDate}|before_or_equal:{$today}",
      ]);

      $companyId = (int) Auth::user()->company_id;
      $user = User::where('company_id', $companyId)->findOrFail((int) $validated['user_id']);

      $settlementAmount = round((float) $validated['settlement_amount'], 2);
      $adjustmentType   = (int) $validated['adjustment_type'];
      $settlementDate   = $validated['settlement_date'] ?: $today;
      $attDate          = $validated['last_attendance_date'];
      $pcDate           = $validated['last_petty_cash_date'];

      $result = DB::transaction(function () use (
         $companyId,
         $user,
         $settlementAmount,
         $adjustmentType,
         $settlementDate,
         $attDate,
         $pcDate
      ) {
         $existing = PettyCashUserSettlement::where('company_id', $companyId)
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

         if ($existing) {
            $existing->update([
               'settlement_amount' => $settlementAmount,
               'adjustment_type'   => $adjustmentType,
               'settlement_date'   => $settlementDate,
            ]);
            $settlementId = $existing->id;
            $action = 'updated';
         } else {
            $created = PettyCashUserSettlement::create([
               'company_id'        => $companyId,
               'user_id'           => $user->id,
               'settlement_amount' => $settlementAmount,
               'adjustment_type'   => $adjustmentType,
               'settlement_date'   => $settlementDate,
            ]);
            $settlementId = $created->id;
            $action = 'inserted';
         }

         $attUpdated = DB::table('at_attendances')
            ->where('company_id', $companyId)
            ->where('user_id', $user->id)
            ->where('settled', 0)
            ->whereDate('attendance_date', '<=', $attDate)
            ->update([
               'settled'    => 1,
               'updated_at' => now(),
            ]);

         $pcUpdated = DB::table('petty_cash_transactions')
            ->where('company_id', $companyId)
            ->where('user_id', $user->id)
            ->where('settled', 0)
            ->whereDate('transaction_date', '<=', $pcDate)
            ->update([
               'settled'    => 1,
               'updated_at' => now(),
            ]);

         return [
            'action'             => $action,
            'settlement_id'      => $settlementId,
            'attendance_settled' => $attUpdated,
            'petty_cash_settled' => $pcUpdated,
         ];
      });

      $verb = $result['action'] === 'updated' ? 'updated' : 'saved';

      return response()->json([
         'status'  => 'success',
         'message' => "Settlement {$verb} (₹ " . number_format($settlementAmount, 2) . "). Marked {$result['attendance_settled']} attendance & {$result['petty_cash_settled']} petty cash record(s) as settled.",
         'data'    => $result,
      ]);
   }

   public function updateStatus(Request $request): JsonResponse
   {
      $request->validate([
         'id'     => 'required|integer|exists:users,id',
         'status' => 'required|in:0,1',
      ]);

      $companyId = Auth::user()->company_id;
      $user = User::where('company_id', $companyId)->findOrFail($request->id);
      $user->status = (int) $request->status;
      $user->save();

      return response()->json([
         'status'  => 'success',
         'message' => 'Status updated successfully.',
      ]);
   }

   public function updatePassword(Request $request): JsonResponse
   {
      $request->validate([
         'user_id'  => 'required|integer|exists:users,id',
         'password' => 'required|string|min:6',
      ]);

      $companyId = Auth::user()->company_id;
      $user = User::where('company_id', $companyId)->findOrFail($request->user_id);

      $user->password = Hash::make($request->password);
      $user->save();

      return response()->json([
         'status'  => 'success',
         'message' => 'Password updated successfully.',
      ]);
   }

   public function getUserModules(Request $request): JsonResponse
   {
      $companyId = Auth::user()->company_id;
      $userId = $request->user_id;

      $assignedModuleIds = AssignModule::where('company_id', $companyId)->pluck('module_id');
      $groupedModules = Module::whereIn('id', $assignedModuleIds)
         ->where('status', 1)
         ->orderBy('group_order')
         ->get()
         ->groupBy('group_name');

      $userModules = UserModule::where('company_id', $companyId)
         ->where('user_id', $userId)
         ->pluck('module_id')
         ->toArray();

      return response()->json([
         'status'         => 'success',
         'groupedModules' => $groupedModules,
         'userModules'    => $userModules,
      ]);
   }

   public function updateUserModules(Request $request): JsonResponse
   {
      $request->validate([
         'user_id'   => 'required|integer|exists:users,id',
         'modules'   => 'nullable|array',
         'modules.*' => 'exists:modules,id',
      ]);

      $companyId = Auth::user()->company_id;
      $user = User::where('company_id', $companyId)->findOrFail($request->user_id);

      if ((int) $user->role !== 2) {
         return response()->json([
            'status'  => 'error',
            'message' => 'Modules can only be assigned to Admin accounts.',
         ], 422);
      }

      UserModule::where('company_id', $companyId)
         ->where('user_id', $user->id)
         ->delete();

      if ($request->has('modules') && is_array($request->modules)) {
         foreach ($request->modules as $moduleId) {
            UserModule::create([
               'company_id' => $companyId,
               'user_id'    => $user->id,
               'module_id'  => $moduleId,
            ]);
         }
      }

      return response()->json([
         'status'  => 'success',
         'message' => 'Modules permissions updated successfully.',
      ]);
   }

   public function exportPdf(Request $request)
   {
      $role = (int) $request->get('role', 3);
      $companyId = (int) Auth::user()->company_id;

      $latestSettlementIds = DB::table('petty_cash_user_settlements')
         ->select(DB::raw('MAX(id) as id'))
         ->where('company_id', $companyId)
         ->groupBy('user_id');

      $latestSettlements = DB::table('petty_cash_user_settlements as pcus')
         ->joinSub($latestSettlementIds, 'latest_pcus', function ($join) {
            $join->on('pcus.id', '=', 'latest_pcus.id');
         })
         ->select([
            'pcus.user_id',
            'pcus.settlement_amount',
            'pcus.adjustment_type',
         ]);

      $users = User::with('company')
         ->leftJoinSub($latestSettlements, 'latest_settlement', function ($join) {
            $join->on('users.id', '=', 'latest_settlement.user_id');
         })
         ->where('users.company_id', $companyId)
         ->where('users.role', $role)
         ->select([
            'users.*',
            'latest_settlement.settlement_amount as settled_amount',
            'latest_settlement.adjustment_type as settled_adjustment_type',
         ])
         ->get();

      $company = Company::find($companyId);

      $data = [
         'users'        => $users,
         'role_title'   => $role === 2 ? 'Admins Directory' : 'Users Directory',
         'company_name' => $company ? $company->company_name : 'OMSystem Portal',
         'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png'
      ];

      $pdf = Pdf::loadView('um.pdf.users_list', $data);
      return $pdf->download(($role === 2 ? 'Admins_List_' : 'Users_List_') . date('Ymd_His') . '.pdf');
   }

   public function downloadTemplate()
   {
      $headers = [
         'Content-Type'        => 'text/csv; charset=UTF-8',
         'Content-Disposition' => 'attachment; filename="users_import_template.csv"',
      ];

      $columns = [
         'First Name*',
         'Last Name',
         'Email ID*',
         'Contact Number*',
         'Gender (1=Male, 2=Female, 3=Other)',
         'Daily Wage*',
         'Password* (Min 6 chars)',
      ];

      $sampleRow = [
         'Rahul',
         'Sharma',
         'rahul@example.com',
         '987-654-3210',
         '1',
         '500',
         '123456',
      ];

      $callback = function () use ($columns, $sampleRow) {
         $file = fopen('php://output', 'w');
         fwrite($file, "\xEF\xBB\xBF");
         fputcsv($file, $columns);
         fputcsv($file, $sampleRow);
         fclose($file);
      };

      return response()->stream($callback, 200, $headers);
   }

   public function import(Request $request): JsonResponse
   {
      $request->validate([
         'file' => 'required|file|mimes:csv,txt,xls|max:5120',
      ]);

      $file = $request->file('file');
      $ext = strtolower($file->getClientOriginalExtension());
      $rows = [];

      if ($ext === 'xls' && class_exists(\Shuchkin\SimpleXLS::class)) {
         if ($xls = \Shuchkin\SimpleXLS::parse($file->getRealPath())) {
            $rows = $xls->rows();
         } else {
            return response()->json([
               'status'  => 'error',
               'message' => 'Could not parse .xls file. Please use the downloaded template.',
            ], 422);
         }
      } else {
         if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
               $rows[] = $data;
            }
            fclose($handle);
         }
      }

      if (count($rows) <= 1) {
         return response()->json([
            'status'  => 'error',
            'message' => 'The uploaded file is empty or contains only headers.',
         ], 422);
      }

      $companyId = Auth::user()->company_id;
      $adminId = Auth::id();
      $imported = 0;
      $skipped = 0;

      foreach (array_slice($rows, 1) as $row) {
         $firstName = trim((string) ($row[0] ?? ''));
         $lastName  = trim((string) ($row[1] ?? ''));
         $email     = trim((string) ($row[2] ?? ''));
         $phoneRaw  = trim((string) ($row[3] ?? ''));
         $genderRaw = trim((string) ($row[4] ?? ''));
         $wageRaw   = trim((string) ($row[5] ?? '0'));
         $password  = trim((string) ($row[6] ?? ''));

         if ($firstName === '' || $email === '' || $phoneRaw === '' || strlen($password) < 6) {
            $skipped++;
            continue;
         }

         if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $skipped++;
            continue;
         }

         $cleanPhone = preg_replace('/\D/', '', $phoneRaw);
         $formattedPhone = strlen($cleanPhone) >= 10
            ? substr($cleanPhone, 0, 3) . '-' . substr($cleanPhone, 3, 3) . '-' . substr($cleanPhone, 6, 4)
            : $phoneRaw;

         if (User::where('email', $email)->orWhere('phone', $formattedPhone)->exists()) {
            $skipped++;
            continue;
         }

         $gender = in_array((int) $genderRaw, [1, 2, 3], true) ? (int) $genderRaw : null;
         $wage = is_numeric($wageRaw) && (float) $wageRaw >= 0 ? (float) $wageRaw : 0;

         $user = User::create([
            'first_name'   => $firstName,
            'last_name'    => $lastName !== '' ? $lastName : null,
            'email'        => $email,
            'password'     => Hash::make($password),
            'company_id'   => $companyId,
            'role'         => 3,
            'phone'        => $formattedPhone,
            'gender'       => $gender,
            'current_wage' => $wage,
            'status'       => 1,
         ]);

         if ($wage > 0) {
            UserWageLog::create([
               'user_id'    => $user->id,
               'company_id' => $companyId,
               'old_wage'   => 0.00,
               'new_wage'   => $wage,
               'changed_by' => $adminId,
            ]);
         }

         $imported++;
      }

      return response()->json([
         'status'  => 'success',
         'message' => "Imported {$imported} user(s). Skipped {$skipped} duplicate/invalid row(s).",
      ]);
   }
}
