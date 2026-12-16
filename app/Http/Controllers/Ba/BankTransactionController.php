<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use App\Models\BaCompanyAccount;
use App\Models\BaTransaction;
use App\Models\Company;
use App\Models\Project;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class BankTransactionController extends Controller
{
    public function index(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;

        $data['title'] = 'Bank Transactions / Ledger';
        $data['accounts'] = BaCompanyAccount::forCompany($companyId)
            ->active()
            ->orderBy('bank_name')
            ->get();

        $data['projects'] = Project::where('company_id', $companyId)
            ->orderBy('id', 'desc')
            ->get();

        return view('ba.view_transactions', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $query = BaTransaction::with(['bankAccount', 'project', 'creator'])
            ->forCompany($companyId);

        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', (int) $request->bank_account_id);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', (int) $request->project_id);
        }

        if ($request->filled('type')) {
            $query->where('type', (int) $request->type);
        }

        // Apply default latest-first ordering when client has not sent explicit column sort
        if (!$request->has('order')) {
            $query->orderByDesc('transaction_date')->orderByDesc('id');
        }

        return DataTables::of($query)
            ->addColumn('date_formatted', function ($row) {
                $dateStr = $row->transaction_date
                    ? $row->transaction_date->format('d-m-Y')
                    : '-';

                return '<span class="fw-medium text-dark">' . e($dateStr) . '</span>';
            })
            ->addColumn('account_info', function ($row) {
                if (!$row->bankAccount) {
                    return '<span class="text-muted">N/A</span>';
                }

                return '<div class="fw-semibold text-dark">' . e($row->bankAccount->bank_name) . '</div>'
                    . '<div class="small text-muted">A/C: ' . e($row->bankAccount->account_number) . '</div>';
            })
            ->addColumn('type_badge', function ($row) {
                $isCredit = (int) $row->type === BaTransaction::TYPE_CREDIT;

                if ($isCredit) {
                    return '<span class="badge bg-success">Credit (+)</span>';
                }

                return '<span class="badge bg-danger">Debit (-)</span>';
            })
            ->addColumn('amount_formatted', function ($row) {
                $isCredit = (int) $row->type === BaTransaction::TYPE_CREDIT;
                $sign = $isCredit ? '+' : '-';
                $cls = $isCredit ? 'text-success' : 'text-danger';

                return '<span class="fw-bold ' . $cls . '">' . $sign . ' ₹ ' . number_format((float) ($row->amount ?? 0), 2) . '</span>';
            })
            ->addColumn('balance_after_formatted', function ($row) {
                return '<span class="fw-semibold text-dark">₹ ' . number_format((float) ($row->balance_after ?? 0), 2) . '</span>';
            })
            ->addColumn('project_info', function ($row) {
                $projectName = $row->project?->project_name ?? $row->project?->title ?? $row->project?->name ?? null;

                return $projectName
                    ? '<span class="badge bg-light text-dark border">' . e($projectName) . '</span>'
                    : '<span class="text-muted small">-</span>';
            })
            ->addColumn('details_info', function ($row) {
                $parts = [];
                $modeLabel = $row->payment_mode ? (BaTransaction::PAYMENT_MODES[(int) $row->payment_mode] ?? null) : null;
                if ($modeLabel) {
                    $parts[] = 'Mode: ' . e($modeLabel);
                }
                if ($row->reference_no) {
                    $parts[] = 'Ref: ' . e($row->reference_no);
                }
                if ($row->source_module) {
                    $parts[] = 'Source: ' . e($row->source_module);
                }

                $line1 = count($parts) ? '<div class="small text-muted">' . implode(' | ', $parts) . '</div>' : '';
                $line2 = $row->notes ? '<div class="small text-dark">' . e($row->notes) . '</div>' : '';

                return ($line1 . $line2) ?: '<span class="text-muted small">-</span>';
            })
            ->rawColumns(['date_formatted', 'account_info', 'type_badge', 'amount_formatted', 'balance_after_formatted', 'project_info', 'details_info'])
            ->make(true);
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;

        $query = BaTransaction::with(['bankAccount', 'project'])
            ->forCompany($companyId);

        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', (int) $request->bank_account_id);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', (int) $request->project_id);
        }

        if ($request->filled('type')) {
            $query->where('type', (int) $request->type);
        }

        $transactions = $query->orderByDesc('transaction_date')->orderByDesc('id')->get();
        $company = Company::find($companyId);

        $data = [
            'transactions' => $transactions,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = Pdf::loadView('ba.pdf.transactions_list', $data);

        return $pdf->download('Bank_Transactions_' . date('Ymd_His') . '.pdf');
    }
}
