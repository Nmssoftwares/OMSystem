<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use App\Models\BaCompanyAccount;
use App\Models\BaTransaction;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $accountsQuery = BaCompanyAccount::forCompany($companyId);
        $transactionsQuery = BaTransaction::forCompany($companyId);

        $data['title']          = 'BA - Bank Accounts Dashboard';
        $data['totalAccounts']  = (clone $accountsQuery)->count();
        $data['activeAccounts'] = (clone $accountsQuery)->active()->count();
        $data['totalBalance']   = (clone $accountsQuery)->active()->sum('current_balance');
        $data['totalCredit']    = (clone $transactionsQuery)->where('type', BaTransaction::TYPE_CREDIT)->sum('amount');
        $data['totalDebit']     = (clone $transactionsQuery)->where('type', BaTransaction::TYPE_DEBIT)->sum('amount');
        $data['recentTransactions'] = BaTransaction::with(['bankAccount', 'project'])
            ->forCompany($companyId)
            ->latest('transaction_date')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('ba.dashboard', $data);
    }
}
