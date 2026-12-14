<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use App\Models\BaCompanyAccount;
use App\Models\BaTransaction;

class DashboardController extends Controller
{
    public function index()
    {
        $companyId = auth()->user()->company_id;

        $accountsQuery = BaCompanyAccount::forCompany($companyId);
        $transactionsQuery = BaTransaction::forCompany($companyId);

        $totalAccounts  = (clone $accountsQuery)->count();
        $activeAccounts = (clone $accountsQuery)->active()->count();
        $inactiveAccounts = max(0, $totalAccounts - $activeAccounts);
        $totalBalance   = (float) (clone $accountsQuery)->active()->sum('current_balance');
        $totalCredit    = (float) (clone $transactionsQuery)->where('type', BaTransaction::TYPE_CREDIT)->sum('amount');
        $totalDebit     = (float) (clone $transactionsQuery)->where('type', BaTransaction::TYPE_DEBIT)->sum('amount');

        return view('ba.dashboard', [
            'title'            => 'BA - Bank Accounts Dashboard',
            'totalAccounts'    => $totalAccounts,
            'activeAccounts'   => $activeAccounts,
            'inactiveAccounts' => $inactiveAccounts,
            'totalBalance'     => $totalBalance,
            'totalCredit'      => $totalCredit,
            'totalDebit'       => $totalDebit,
        ]);
    }
}
