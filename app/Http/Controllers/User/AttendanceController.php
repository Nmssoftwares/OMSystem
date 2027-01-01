<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AtAttendance;
use App\Models\PettyCashTransaction;
use App\Models\UserWageLog;
use Illuminate\Database\Eloquent\Builder;

class AttendanceController extends Controller
{
    public function __invoke()
    {
        return $this->page('attendance', $this->monthData(12, false));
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

    protected function page(string $view, array $data)
    {
        return response()->view('user.' . $view, $data + ['worker' => auth()->user()])
            ->header('Cache-Control', 'private, no-store');
    }

    protected function monthData(int $count = 3, bool $includePay = true): array
    {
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
        $rate = auth()->user()->current_wage;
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
            ->whereBetween('transaction_date', $range)
            ->orderByDesc('transaction_date')
            ->orderByDesc('petty_cash_transactions.id')
            ->get(['transaction_date', 'amount', 'notes', 't.type_name', 't.is_deduct_from_salary']);

        // Round in paise before subtracting the deductions.
        $gross = (int) round($units * round($rate * 100));
        $taken = $cash->sum(fn($row) => $row->is_deduct_from_salary ? (int) round($row->amount * 100) : 0);
        $salary = $gross / 100;
        $upaad = $taken / 100;
        $remainingSalary = max(0, $gross - $taken) / 100;
        $extraAdvance = max(0, $taken - $gross) / 100;
        $percent = $gross > 0 ? min(100, max(0, 100 * $taken / $gross)) : ($taken > 0 ? 100 : 0);

        return $data + compact('rate', 'cash', 'salary', 'upaad', 'remainingSalary', 'extraAdvance', 'percent');
    }
}
