<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $accountsQuery = BankAccount::where('company_id', $companyId);

        $data['title']         = 'BA - Bank Accounts Dashboard';
        $data['totalAccounts'] = (clone $accountsQuery)->count();
        $data['activeAccounts'] = (clone $accountsQuery)->where('status', 1)->count();
        $data['totalBalance']  = (clone $accountsQuery)->where('status', 1)->sum('current_balance');

        return view('ba.dashboard', $data);
    }
}
