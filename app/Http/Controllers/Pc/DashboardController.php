<?php

namespace App\Http\Controllers\Pc;

use App\Http\Controllers\Controller;
use App\Models\PettyCashTransaction;
use Illuminate\Http\Request;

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

        $data['deductibleAmount'] = (float) ((clone $baseQuery)
            ->whereHas('transactionType', fn($q) => $q->where('is_deduct_from_salary', 1))
            ->sum('amount') ?? 0);
        $data['nonDeductibleAmount'] = max(0, round($data['totalDisbursed'] - $data['deductibleAmount'], 2));

        $data['cashDisbursedAmount'] = (float) ((clone $baseQuery)
            ->where('payment_mode', 'cash')
            ->sum('amount') ?? 0);
        $data['bankDisbursedAmount'] = (float) ((clone $baseQuery)
            ->where('payment_mode', 'bank')
            ->sum('amount') ?? 0);

        $data['recentTransactions'] = PettyCashTransaction::with(['user', 'transactionType', 'bankAccount'])
            ->where('company_id', $companyId)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        return view('pc.dashboard', $data);
    }
}
