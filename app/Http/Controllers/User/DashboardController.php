<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AtAttendance;
use App\Models\PettyCashTransaction;
use App\Models\UserWageLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();
        abort_unless($user && $user->company_id && (int) $user->status === 1, 403);

        $data = $this->monthData(12, true);

        return response()->view('user.dashboard', $data + ['worker' => $user])
            ->header('Cache-Control', 'private, no-store');
    }

    protected function owned(string $model): Builder
    {
        $user = auth()->user();
        abort_unless($user && $user->company_id && (int) $user->status === 1, 403);

        $instance = new $model;

        return $model::query()
            ->where($instance->qualifyColumn('company_id'), $user->company_id)
            ->where($instance->qualifyColumn('user_id'), $user->id);
    }

    protected function monthData(int $count = 3, bool $includePay = true): array
    {
        $user = auth()->user();
        $current = now()->toImmutable()->startOfMonth();
        $months = [];
        for ($i = 0; $i < $count; $i++) {
            $date = $current->subMonths($i);
            $months[$date->format('Y-m')] = $date;
        }
        $selected = request()->query('month');
        $month = is_string($selected) ? ($months[$selected] ?? $current) : $current;
        $range = [$month->toDateString(), $month->endOfMonth()->toDateString()];

        $days = $this->owned(AtAttendance::class)
            ->where('settled', 0)
            ->whereBetween('attendance_date', $range)
            ->get(['attendance_date', 'attendance_code', 'day_units'])
            ->keyBy(fn($row) => $row->attendance_date->day);

        $units = $days->sum('day_units');
        $absent = $days->whereStrict('attendance_code', AtAttendance::CODE_ABSENT)->count();
        $ot = $days->sum(fn($row) => max(0, $row->day_units - 1));
        $data = compact('month', 'months', 'days', 'units', 'absent', 'ot');

        if (!$includePay) {
            return $data;
        }

        // One rate per month. The first later change preserves the previous month's closing rate.
        $rate = $user->current_wage;
        if ($month->lt($current)) {
            $rate = $this->owned(UserWageLog::class)
                ->where('created_at', '>=', $month->addMonth())
                ->orderBy('created_at')
                ->orderBy('id')
                ->value('old_wage') ?? $rate;
        }

        $cash = $this->owned(PettyCashTransaction::class)
            ->leftJoin('petty_cash_transaction_types as t', function ($join) {
                $join->on('t.id', '=', 'petty_cash_transactions.transaction_type')
                    ->on('t.company_id', '=', 'petty_cash_transactions.company_id');
            })
            ->where('petty_cash_transactions.settled', 0)
            ->whereBetween('transaction_date', $range)
            ->orderByDesc('transaction_date')
            ->orderByDesc('petty_cash_transactions.id')
            ->get(['transaction_date', 'amount', 'notes', 't.type_name', 't.is_deduct_from_salary']);

        // Latest settlement adjustment: 1 = Credit (+), 2 = Debit (-)
        $latestSettlement = DB::table('petty_cash_user_settlements')
            ->where('company_id', (int) $user->company_id)
            ->where('user_id', (int) $user->id)
            ->orderByDesc('settlement_date')
            ->orderByDesc('id')
            ->first(['settlement_amount', 'adjustment_type']);

        $settlementAdjustmentPaise = 0;
        $settlementAdjustment = 0.0;
        $settlementType = null;

        if ($latestSettlement) {
            $settlementType = (int) $latestSettlement->adjustment_type;
            $rawPaise = (int) round(((float) $latestSettlement->settlement_amount) * 100);
            $settlementAdjustmentPaise = $settlementType === 2 ? -$rawPaise : $rawPaise;
            $settlementAdjustment = $settlementAdjustmentPaise / 100;
        }

        // Round in paise before applying settlement adjustment & deductions.
        $baseGross = (int) round($units * round($rate * 100));
        $netGross = $baseGross + $settlementAdjustmentPaise;
        $taken = $cash->sum(fn($row) => $row->is_deduct_from_salary ? (int) round($row->amount * 100) : 0);

        $salary = $netGross / 100;
        $upaad = $taken / 100;
        $remainingSalary = max(0, $netGross - $taken) / 100;
        $extraAdvance = max(0, $taken - $netGross) / 100;
        $percent = $netGross > 0 ? min(100, max(0, 100 * $taken / $netGross)) : ($taken > 0 ? 100 : 0);

        return $data + compact(
            'rate',
            'cash',
            'salary',
            'upaad',
            'remainingSalary',
            'extraAdvance',
            'percent',
            'settlementAdjustment',
            'settlementType'
        );
    }
}
