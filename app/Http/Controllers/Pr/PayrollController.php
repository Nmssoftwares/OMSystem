<?php

namespace App\Http\Controllers\Pr;

use App\Http\Controllers\Controller;
use App\Models\AtAttendance;
use App\Models\Company;
use App\Models\PettyCashTransaction;
use App\Models\PettyCashTransactionType;
use App\Models\PrPayroll;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PayrollController extends Controller
{
    private const ADMIN_ROLE = 2;
    private const EMPLOYEE_ROLE = 3;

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

    private function computeAmounts(float $dayUnits, float $dailyRate, float $advanceDeducted, float $bonusAmount = 0.0): array
    {
        $grossAmount = round($dayUnits * $dailyRate, 2);
        $netPayable = round($grossAmount + $bonusAmount - $advanceDeducted, 2);

        return [
            'gross_amount' => $grossAmount,
            'net_payable'  => $netPayable,
        ];
    }

    /**
     * Sum salary-deductible Petty Cash transactions for given users within [startDate, endDate].
     */
    private function getDeductibleAdvanceMap(int $companyId, Collection $userIds, string $startDate, string $endDate): Collection
    {
        if ($userIds->isEmpty()) {
            return collect();
        }

        $deductibleTypeIds = PettyCashTransactionType::where('company_id', $companyId)
            ->where('is_deduct_from_salary', 1)
            ->pluck('id');

        if ($deductibleTypeIds->isEmpty()) {
            return collect();
        }

        return PettyCashTransaction::where('company_id', $companyId)
            ->whereIn('user_id', $userIds)
            ->whereIn('transaction_type', $deductibleTypeIds)
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->selectRaw('user_id, COALESCE(SUM(amount), 0) as total_advance')
            ->groupBy('user_id')
            ->pluck('total_advance', 'user_id');
    }

    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $monthCarbon = $this->resolveMonth($request->query('month'));
        $selectedMonth = $monthCarbon->format('Y-m');
        $maxMonth = Carbon::today()->format('Y-m');

        $summary = PrPayroll::where('company_id', $companyId)
            ->where('payroll_month', $selectedMonth)
            ->selectRaw('
                COUNT(*) as total_records,
                COALESCE(SUM(gross_amount), 0) as total_gross,
                COALESCE(SUM(advance_deducted), 0) as total_advance,
                COALESCE(SUM(net_payable), 0) as total_net,
                COALESCE(SUM(CASE WHEN status = ? THEN net_payable ELSE 0 END), 0) as paid_amount,
                COALESCE(SUM(CASE WHEN status = ? THEN net_payable ELSE 0 END), 0) as pending_amount
            ', [PrPayroll::STATUS_PAID, PrPayroll::STATUS_PENDING])
            ->first();

        return view('pr.payroll', [
            'title'         => 'PR - Monthly Payroll',
            'selectedMonth' => $selectedMonth,
            'maxMonth'      => $maxMonth,
            'monthLabel'    => $monthCarbon->format('F Y'),
            'statusMeta'    => PrPayroll::STATUS_META,
            'paymentModes'  => PrPayroll::PAYMENT_MODES,
            'summary'       => $summary,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $monthCarbon = $this->resolveMonth($request->input('payroll_month'));
        $selectedMonth = $monthCarbon->format('Y-m');
        $roleFilter = $request->input('role');
        $statusFilter = $request->input('status');

        $query = PrPayroll::query()
            ->join('users as emp', function ($join) use ($companyId) {
                $join->on('emp.id', '=', 'pr_payrolls.user_id')
                    ->where('emp.company_id', '=', $companyId)
                    ->whereIn('emp.role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE]);
            })
            ->where('pr_payrolls.company_id', $companyId)
            ->where('pr_payrolls.payroll_month', $selectedMonth)
            ->when(in_array((int) $roleFilter, [self::ADMIN_ROLE, self::EMPLOYEE_ROLE], true), function ($q) use ($roleFilter) {
                $q->where('emp.role', (int) $roleFilter);
            })
            ->when($statusFilter !== null && $statusFilter !== '', function ($q) use ($statusFilter) {
                $q->where('pr_payrolls.status', (int) $statusFilter);
            })
            ->select([
                'pr_payrolls.id',
                'pr_payrolls.user_id',
                'pr_payrolls.payroll_month',
                'pr_payrolls.total_day_units',
                'pr_payrolls.daily_rate',
                'pr_payrolls.gross_amount',
                'pr_payrolls.advance_deducted',
                'pr_payrolls.bonus_amount',
                'pr_payrolls.net_payable',
                'pr_payrolls.status',
                'pr_payrolls.payment_mode',
                'pr_payrolls.paid_date',
                'pr_payrolls.remarks',
                'emp.first_name',
                'emp.last_name',
                'emp.employee_code',
                'emp.designation',
                'emp.role as emp_role',
            ]);

        $statusMeta = PrPayroll::STATUS_META;

        return DataTables::of($query)
            ->addIndexColumn()
            ->filterColumn('staff_name', function ($q, $keyword) {
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('emp.first_name', 'like', "%{$keyword}%")
                        ->orWhere('emp.last_name', 'like', "%{$keyword}%")
                        ->orWhere('emp.employee_code', 'like', "%{$keyword}%")
                        ->orWhere('emp.designation', 'like', "%{$keyword}%");
                });
            })
            ->addColumn('staff_name', function ($row) {
                $name = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                $code = $row->employee_code
                    ? '<span class="badge bg-light text-dark border me-1">' . e($row->employee_code) . '</span>'
                    : '';
                $roleBadge = (int) $row->emp_role === self::ADMIN_ROLE
                    ? '<span class="badge bg-info-subtle text-info border ms-1">Admin</span>'
                    : '';
                $desig = $row->designation
                    ? '<small class="text-muted d-block">' . e($row->designation) . '</small>'
                    : '';

                return '<div class="fw-bold text-dark">' . $code . e($name ?: 'N/A') . $roleBadge . '</div>' . $desig;
            })
            ->addColumn('units_formatted', function ($row) {
                return '<span class="fw-bold text-dark">' . number_format((float) $row->total_day_units, 1) . '</span>';
            })
            ->addColumn('rate_formatted', function ($row) {
                return '&#8377;' . number_format((float) $row->daily_rate, 0);
            })
            ->addColumn('gross_formatted', function ($row) {
                return '<span class="fw-semibold text-dark">&#8377;' . number_format((float) $row->gross_amount, 2) . '</span>';
            })
            ->addColumn('advance_formatted', function ($row) {
                $adv = (float) $row->advance_deducted;
                return $adv > 0
                    ? '<span class="text-danger fw-semibold">-&#8377;' . number_format($adv, 2) . '</span>'
                    : '<span class="text-muted">&#8377;0.00</span>';
            })
            ->addColumn('net_formatted', function ($row) {
                $net = (float) $row->net_payable;
                $cls = $net < 0 ? 'text-danger' : 'text-success';
                return '<span class="fw-bold ' . $cls . '">&#8377;' . number_format($net, 2) . '</span>';
            })
            ->addColumn('status_badge', function ($row) use ($statusMeta) {
                $meta = $statusMeta[(int) $row->status] ?? ['label' => 'Pending', 'badge' => 'warning text-dark'];
                $paidInfo = ((int) $row->status === PrPayroll::STATUS_PAID && $row->paid_date)
                    ? '<small class="text-muted d-block">' . Carbon::parse($row->paid_date)->format('d-M-Y') . ($row->payment_mode ? ' (' . e($row->payment_mode) . ')' : '') . '</small>'
                    : '';

                return '<span class="badge bg-' . e($meta['badge']) . '">' . e($meta['label']) . '</span>' . $paidInfo;
            })
            ->addColumn('action', function ($row) {
                $name = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                $isPaid = (int) $row->status === PrPayroll::STATUS_PAID;
                $slipUrl = route('pr.payroll.slip.pdf', $row->id);

                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';

                if (!$isPaid) {
                    $html .= '<button type="button" class="btn btn-sm btn-outline-secondary rounded-circle recalculateBtn" '
                        . 'data-id="' . $row->id . '" title="Recalculate from Attendance &amp; Advance" '
                        . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-arrow-repeat fs-6"></i></button>';

                    $html .= '<button type="button" class="btn btn-sm btn-outline-success rounded-circle payPayrollBtn" '
                        . 'data-id="' . $row->id . '" '
                        . 'data-name="' . e($name ?: 'N/A') . '" '
                        . 'data-gross="' . number_format((float) $row->gross_amount, 2, '.', '') . '" '
                        . 'data-advance="' . number_format((float) $row->advance_deducted, 2, '.', '') . '" '
                        . 'data-bonus="' . number_format((float) $row->bonus_amount, 2, '.', '') . '" '
                        . 'data-net="' . number_format((float) $row->net_payable, 2, '.', '') . '" '
                        . 'title="Settle &amp; Mark Paid" '
                        . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-cash-coin fs-6"></i></button>';

                    $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deletePayrollBtn" '
                        . 'data-id="' . $row->id . '" title="Delete Draft" '
                        . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-trash fs-6"></i></button>';
                } else {
                    $html .= '<a href="' . $slipUrl . '" class="btn btn-sm btn-outline-primary rounded-circle" '
                        . 'title="Download Wage Slip PDF" '
                        . 'style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;">'
                        . '<i class="bi bi-file-earmark-pdf fs-6"></i></a>';
                }

                $html .= '</div>';
                return $html;
            })
            ->rawColumns(['staff_name', 'units_formatted', 'rate_formatted', 'gross_formatted', 'advance_formatted', 'net_formatted', 'status_badge', 'action'])
            ->make(true);
    }

    public function generate(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $maxMonth = Carbon::today()->format('Y-m');

        $validated = $request->validate([
            'payroll_month' => ['required', 'date_format:Y-m', "before_or_equal:{$maxMonth}"],
        ]);

        $monthCarbon = $this->resolveMonth($validated['payroll_month']);
        $selectedMonth = $monthCarbon->format('Y-m');
        $startDate = $monthCarbon->copy()->startOfMonth()->toDateString();
        $endDate = $monthCarbon->copy()->endOfMonth()->toDateString();

        $staff = User::where('company_id', $companyId)
            ->whereIn('role', [self::ADMIN_ROLE, self::EMPLOYEE_ROLE])
            ->where('status', 1)
            ->get(['id', 'current_wage']);

        if ($staff->isEmpty()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No active staff found to generate payroll.',
            ], 422);
        }

        $staffIds = $staff->pluck('id');

        $unitsMap = AtAttendance::where('company_id', $companyId)
            ->whereIn('user_id', $staffIds)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->selectRaw('user_id, COALESCE(SUM(day_units), 0) as total_units')
            ->groupBy('user_id')
            ->pluck('total_units', 'user_id');

        $advanceMap = $this->getDeductibleAdvanceMap($companyId, $staffIds, $startDate, $endDate);

        $existingPayrolls = PrPayroll::where('company_id', $companyId)
            ->where('payroll_month', $selectedMonth)
            ->get()
            ->keyBy('user_id');

        $processorId = auth()->id();
        $now = now();
        $rows = [];
        $skippedPaid = 0;

        foreach ($staff as $user) {
            $uid = (int) $user->id;
            $existing = $existingPayrolls->get($uid);

            // Freeze already paid payroll snapshots
            if ($existing && (int) $existing->status === PrPayroll::STATUS_PAID) {
                $skippedPaid++;
                continue;
            }

            $units = round((float) ($unitsMap[$uid] ?? 0.0), 2);
            $rate = round((float) ($user->current_wage ?? 0.0), 2);
            $advance = round((float) ($advanceMap[$uid] ?? 0.0), 2);
            $bonus = $existing ? round((float) $existing->bonus_amount, 2) : 0.0;
            $calc = $this->computeAmounts($units, $rate, $advance, $bonus);

            $rows[] = [
                'company_id'       => $companyId,
                'user_id'          => $uid,
                'payroll_month'    => $selectedMonth,
                'total_day_units'  => $units,
                'daily_rate'       => $rate,
                'gross_amount'     => $calc['gross_amount'],
                'advance_deducted' => $advance,
                'bonus_amount'     => $bonus,
                'net_payable'      => $calc['net_payable'],
                'status'           => PrPayroll::STATUS_PENDING,
                'payment_mode'     => $existing->payment_mode ?? null,
                'paid_date'        => null,
                'remarks'          => $existing->remarks ?? null,
                'processed_by'     => $processorId,
                'created_at'       => $existing->created_at ?? $now,
                'updated_at'       => $now,
            ];
        }

        try {
            DB::transaction(function () use ($rows) {
                if (!empty($rows)) {
                    PrPayroll::upsert(
                        $rows,
                        ['company_id', 'payroll_month', 'user_id'],
                        [
                            'total_day_units',
                            'daily_rate',
                            'gross_amount',
                            'advance_deducted',
                            'bonus_amount',
                            'net_payable',
                            'processed_by',
                            'updated_at',
                        ]
                    );
                }
            });

            $msg = 'Payroll prepared for ' . $monthCarbon->format('F Y') . ' (' . count($rows) . ' staff updated).';
            if ($skippedPaid > 0) {
                $msg .= ' ' . $skippedPaid . ' paid record(s) kept locked.';
            }

            return response()->json([
                'status'  => 'success',
                'message' => $msg,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to generate payroll: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function recalculate(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $payroll = PrPayroll::where('company_id', $companyId)->findOrFail($id);

        if ((int) $payroll->status === PrPayroll::STATUS_PAID) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Paid payroll records cannot be recalculated.',
            ], 422);
        }

        $user = User::where('company_id', $companyId)->findOrFail($payroll->user_id);
        $monthCarbon = Carbon::createFromFormat('Y-m', $payroll->payroll_month)->startOfMonth();
        $startDate = $monthCarbon->copy()->startOfMonth()->toDateString();
        $endDate = $monthCarbon->copy()->endOfMonth()->toDateString();

        $units = (float) AtAttendance::where('company_id', $companyId)
            ->where('user_id', $payroll->user_id)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->sum('day_units');

        $advanceMap = $this->getDeductibleAdvanceMap($companyId, collect([$payroll->user_id]), $startDate, $endDate);
        $advance = (float) ($advanceMap[$payroll->user_id] ?? 0.0);

        $rate = (float) ($user->current_wage ?? 0.0);
        $bonus = (float) $payroll->bonus_amount;
        $calc = $this->computeAmounts($units, $rate, $advance, $bonus);

        $payroll->update([
            'total_day_units'  => round($units, 2),
            'daily_rate'       => round($rate, 2),
            'gross_amount'     => $calc['gross_amount'],
            'advance_deducted' => round($advance, 2),
            'net_payable'      => $calc['net_payable'],
            'processed_by'     => auth()->id(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Payroll recalculated from attendance and advance ledger.',
        ]);
    }

    public function markPaid(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $payroll = PrPayroll::where('company_id', $companyId)->findOrFail($id);

        if ((int) $payroll->status === PrPayroll::STATUS_PAID) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This payroll record is already marked as Paid.',
            ], 422);
        }

        $validated = $request->validate([
            'advance_deducted' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'bonus_amount'     => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'payment_mode'     => ['required', 'string', 'max:50'],
            'paid_date'        => ['required', 'date'],
            'remarks'          => ['nullable', 'string', 'max:255'],
        ]);

        $advance = round((float) ($validated['advance_deducted'] ?? 0.0), 2);
        $bonus = round((float) ($validated['bonus_amount'] ?? 0.0), 2);
        $calc = $this->computeAmounts((float) $payroll->total_day_units, (float) $payroll->daily_rate, $advance, $bonus);

        $payroll->update([
            'advance_deducted' => $advance,
            'bonus_amount'     => $bonus,
            'gross_amount'     => $calc['gross_amount'],
            'net_payable'      => $calc['net_payable'],
            'status'           => PrPayroll::STATUS_PAID,
            'payment_mode'     => $validated['payment_mode'],
            'paid_date'        => $validated['paid_date'],
            'remarks'          => isset($validated['remarks']) && trim($validated['remarks']) !== '' ? trim($validated['remarks']) : null,
            'processed_by'     => auth()->id(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Payroll marked as Paid successfully.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $payroll = PrPayroll::where('company_id', $companyId)->findOrFail($id);

        if ((int) $payroll->status === PrPayroll::STATUS_PAID) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Paid payroll records cannot be deleted.',
            ], 422);
        }

        $payroll->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Pending payroll entry deleted.',
        ]);
    }

    public function exportExcel(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $monthCarbon = $this->resolveMonth($request->query('month'));
        $selectedMonth = $monthCarbon->format('Y-m');

        $records = PrPayroll::query()
            ->join('users as emp', 'emp.id', '=', 'pr_payrolls.user_id')
            ->where('pr_payrolls.company_id', $companyId)
            ->where('pr_payrolls.payroll_month', $selectedMonth)
            ->select([
                'emp.first_name',
                'emp.last_name',
                'emp.employee_code',
                'emp.designation',
                'pr_payrolls.total_day_units',
                'pr_payrolls.daily_rate',
                'pr_payrolls.gross_amount',
                'pr_payrolls.advance_deducted',
                'pr_payrolls.bonus_amount',
                'pr_payrolls.net_payable',
                'pr_payrolls.status',
                'pr_payrolls.payment_mode',
                'pr_payrolls.paid_date',
            ])
            ->orderBy('emp.first_name')
            ->get();

        $filename = 'Payroll_' . $selectedMonth . '_' . date('His') . '.csv';

        return response()->streamDownload(function () use ($records, $selectedMonth) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['#', 'Code', 'Name', 'Designation', 'Month', 'Day Units', 'Daily Rate', 'Gross', 'Advance', 'Bonus', 'Net Payable', 'Status', 'Paid Date']);

            $totalNet = 0.0;
            foreach ($records as $idx => $r) {
                $name = trim(($r->first_name ?? '') . ' ' . ($r->last_name ?? ''));
                $net = (float) $r->net_payable;
                $totalNet += $net;
                $statusLabel = (int) $r->status === PrPayroll::STATUS_PAID ? 'Paid' : 'Pending';

                fputcsv($handle, [
                    $idx + 1,
                    $r->employee_code ?: '-',
                    $name ?: 'N/A',
                    $r->designation ?: '-',
                    $selectedMonth,
                    number_format((float) $r->total_day_units, 1),
                    number_format((float) $r->daily_rate, 0),
                    number_format((float) $r->gross_amount, 2),
                    number_format((float) $r->advance_deducted, 2),
                    number_format((float) $r->bonus_amount, 2),
                    number_format($net, 2),
                    $statusLabel,
                    $r->paid_date ? Carbon::parse($r->paid_date)->format('d-M-Y') : '-',
                ]);
            }

            fputcsv($handle, ['', '', '', '', '', '', '', '', '', 'Total Net Payable', number_format($totalNet, 2), '', '']);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $monthCarbon = $this->resolveMonth($request->query('month'));
        $selectedMonth = $monthCarbon->format('Y-m');

        $records = PrPayroll::with('user:id,first_name,last_name,employee_code,designation,role')
            ->where('company_id', $companyId)
            ->where('payroll_month', $selectedMonth)
            ->get();

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('pr.pdf.payroll_sheet', [
            'records'      => $records,
            'monthLabel'   => $monthCarbon->format('F Y'),
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Payroll_' . $selectedMonth . '_' . date('His') . '.pdf');
    }

    public function exportSlipPdf(int $id)
    {
        $companyId = auth()->user()->company_id;
        $payroll = PrPayroll::with('user:id,first_name,last_name,employee_code,designation,department,phone')
            ->where('company_id', $companyId)
            ->findOrFail($id);

        $company = Company::find($companyId);

        $pdf = Pdf::loadView('pr.pdf.salary_slip', [
            'payroll'      => $payroll,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ]);

        return $pdf->download('Salary_Slip_' . $payroll->payroll_month . '_' . $payroll->user_id . '.pdf');
    }
}
