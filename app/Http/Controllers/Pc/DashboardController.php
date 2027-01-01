<?php

namespace App\Http\Controllers\Pc;

use App\Http\Controllers\Controller;
use App\Models\PettyCashTransaction;

class DashboardController extends Controller
{
    public function index()
    {
        $companyId = (int) auth()->user()->company_id;

        $data['title'] = 'Petty Cash - Dashboard';

        $baseQuery = PettyCashTransaction::where('company_id', $companyId);

        $data['totalDisbursed'] = (float) ((clone $baseQuery)->sum('amount') ?? 0);
        $data['totalAmount'] = $data['totalDisbursed'];
        $data['cashInHandBalance'] = PettyCashController::getCashInHandBalance($companyId);

        $pendingQuery = (clone $baseQuery)->where('settled', 0);
        $settledQuery = (clone $baseQuery)->where('settled', 1);

        $data['pendingDisbursedAmount'] = (float) ((clone $pendingQuery)->sum('amount') ?? 0);
        $data['settledDisbursedAmount'] = (float) ((clone $settledQuery)->sum('amount') ?? 0);

        $data['pendingCashAmount'] = (float) ((clone $pendingQuery)->where('payment_mode', 'cash')->sum('amount') ?? 0);
        $data['pendingBankAmount'] = (float) ((clone $pendingQuery)->where('payment_mode', 'bank')->sum('amount') ?? 0);

        $data['settledCashAmount'] = (float) ((clone $settledQuery)->where('payment_mode', 'cash')->sum('amount') ?? 0);
        $data['settledBankAmount'] = (float) ((clone $settledQuery)->where('payment_mode', 'bank')->sum('amount') ?? 0);

        $data['deductibleAmount'] = (float) ((clone $baseQuery)
            ->whereHas('transactionType', fn($q) => $q->where('is_deduct_from_salary', 1))->sum('amount') ?? 0);
        $data['nonDeductibleAmount'] = max(0, round($data['totalDisbursed'] - $data['deductibleAmount'], 2));

        $data['cashDisbursedAmount'] = (float) ((clone $baseQuery)
            ->where('payment_mode', 'cash')
            ->sum('amount') ?? 0);
        $data['bankDisbursedAmount'] = (float) ((clone $baseQuery)
            ->where('payment_mode', 'bank')
            ->sum('amount') ?? 0);

        return view('pc.dashboard', $data);
    }
}
