<?php

namespace App\Http\Controllers\Ps;

use App\Http\Controllers\Controller;
use App\Models\BaCompanyAccount;
use App\Models\BaTransaction;
use App\Models\Company;
use App\Models\Project;
use App\Models\ProjectPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class ProjectPaymentController extends Controller
{
   /**
    * Ensure a company has its system-default Cash account and return it.
    */
   private function resolveDefaultCashAccount(int $companyId, bool $forUpdate = false): BaCompanyAccount
   {
      $query = BaCompanyAccount::where('company_id', $companyId)
         ->where('is_system_default', true);

      if ($forUpdate) {
         $query->lockForUpdate();
      }

      $cashAccount = $query->first();

      if ($cashAccount) {
         $cashAccount->paymentModes()->firstOrCreate([
            'company_id'   => $companyId,
            'payment_mode' => 'cash',
         ]);

         return $cashAccount;
      }

      $companyName = Company::whereKey($companyId)->value('company_name') ?: 'Company';

      $account = BaCompanyAccount::firstOrCreate(
         [
            'company_id'     => $companyId,
            'account_number' => 'CASH-' . $companyId,
         ],
         [
            'bank_name'           => 'Cash in Hand',
            'account_holder_name' => $companyName,
            'ifsc_code'           => null,
            'branch_name'         => null,
            'account_type'        => BaCompanyAccount::TYPE_CASH,
            'opening_balance'     => 0.00,
            'current_balance'     => 0.00,
            'is_default'          => false,
            'is_system_default'   => true,
            'status'              => 1,
            'notes'               => 'Default system cash account for cash payments and petty cash.',
         ]
      );

      if (! $account->is_system_default) {
         $account->update([
            'account_type'      => BaCompanyAccount::TYPE_CASH,
            'is_system_default' => true,
         ]);
      }

      $account->paymentModes()->firstOrCreate([
         'company_id'   => $companyId,
         'payment_mode' => 'cash',
      ]);

      return $account->fresh();
   }

   /**
    * Show Project Payments / Client Receipts View
    */
   public function index(Request $request)
   {
      $companyId = (int) auth()->user()->company_id;
      $selectedProjectId = $request->integer('project_id') ?: null;

      $projects = Project::withSum('payments as received_sum', 'amount')
         ->where('company_id', $companyId)
         ->orderBy('project_name', 'asc')
         ->get()
         ->map(function ($project) {
            $contractVal = $project->contract_value !== null ? (float) $project->contract_value : null;
            $receivedVal = (float) ($project->received_sum ?? 0);
            $pendingVal = $contractVal !== null ? max(0.0, $contractVal - $receivedVal) : null;

            return [
               'id'              => $project->id,
               'project_name'    => $project->project_name,
               'project_label'   => $project->project_label,
               'owner_name'      => $project->owner_name,
               'status'          => (int) $project->status,
               'contract_value'  => $contractVal,
               'received_amount' => $receivedVal,
               'pending_balance' => $pendingVal,
            ];
         });

      $defaultCashAccount = DB::transaction(fn() => $this->resolveDefaultCashAccount($companyId, false));

      $accounts = BaCompanyAccount::where('company_id', $companyId)
         ->where('status', 1)
         ->orderByDesc('is_system_default')
         ->orderByDesc('is_default')
         ->orderBy('bank_name', 'asc')
         ->get();

      $totalContract = (float) Project::where('company_id', $companyId)->sum('contract_value');
      $totalReceived = (float) ProjectPayment::where('company_id', $companyId)->sum('amount');
      $totalPending = max(0.0, $totalContract - $totalReceived);

      return view('ps.view_project_payments', [
         'title'                => 'PS - Project Payments & Receipts',
         'projects'             => $projects,
         'projectsMeta'         => $projects->keyBy('id'),
         'accounts'             => $accounts,
         'defaultCashAccountId' => (int) $defaultCashAccount->id,
         'selectedProjectId'    => $selectedProjectId,
         'totalContract'        => $totalContract,
         'totalReceived'        => $totalReceived,
         'totalPending'         => $totalPending,
      ]);
   }

   /**
    * Datatable AJAX Endpoint for Project Payments
    */
   public function datatable(Request $request): JsonResponse
   {
      $companyId = (int) auth()->user()->company_id;

      $query = ProjectPayment::with(['project', 'companyAccount', 'receivedBy'])
         ->where('company_id', $companyId);

      if ($request->filled('project_id')) {
         $query->where('project_id', $request->integer('project_id'));
      }

      if ($request->filled('payment_mode')) {
         $query->where('payment_mode', $request->string('payment_mode')->trim());
      }

      $totalContract = (float) Project::where('company_id', $companyId)->sum('contract_value');
      $totalReceived = (float) ProjectPayment::where('company_id', $companyId)->sum('amount');
      $totalPending = max(0.0, $totalContract - $totalReceived);

      return DataTables::of($query)
         ->addColumn('receipt_col', function ($row) {
            $ref = $row->reference_no ? '<br><small class="text-muted">Ref: ' . e($row->reference_no) . '</small>' : '';
            return '<div><span class="fw-bold text-dark">' . e($row->receipt_no ?? ('#' . $row->id)) . '</span>' . $ref . '</div>';
         })
         ->addColumn('project_col', function ($row) {
            $name = e($row->project->project_name ?? 'NA');
            $label = !empty($row->project->project_label) ? ' <span class="badge bg-light text-primary border">' . e($row->project->project_label) . '</span>' : '';
            $owner = !empty($row->project->owner_name) ? '<br><small class="text-muted">Owner: ' . e($row->project->owner_name) . '</small>' : '';
            return '<div><span class="fw-semibold text-dark">' . $name . '</span>' . $label . $owner . '</div>';
         })
         ->addColumn('date_col', function ($row) {
            $dateStr = $row->payment_date ? Carbon::parse($row->payment_date)->format('d-m-Y') : '-';
            $typeBadge = $row->payment_type ? '<br><span class="badge bg-info-subtle text-info-emphasis mt-1">' . e($row->payment_type) . '</span>' : '';
            return '<div><span class="fw-semibold">' . $dateStr . '</span>' . $typeBadge . '</div>';
         })
         ->addColumn('account_col', function ($row) {
            $mode = e($row->payment_mode ?? 'Bank Transfer');
            if ($row->companyAccount) {
               $accName = e($row->companyAccount->bank_name);
               $accNum = e($row->companyAccount->account_number);
               return '<div><span class="badge bg-secondary-subtle text-emphasis-secondary">' . $mode . '</span><br><small class="text-muted">' . $accName . ' (' . $accNum . ')</small></div>';
            }
            return '<div><span class="badge bg-secondary-subtle text-emphasis-secondary">' . $mode . '</span><br><small class="text-muted">No Account Linked</small></div>';
         })
         ->addColumn('amount_col', function ($row) {
            $remark = $row->remarks ? '<br><small class="text-muted">' . e(Str::limit($row->remarks, 40)) . '</small>' : '';
            return '<div><span class="fw-bold text-success">₹' . number_format((float) $row->amount, 2) . '</span>' . $remark . '</div>';
         })
         ->addColumn('action', function ($row) {
            $payload = e(json_encode([
               'id'                 => $row->id,
               'project_id'         => $row->project_id,
               'company_account_id' => $row->company_account_id,
               'receipt_no'         => $row->receipt_no,
               'payment_date'       => $row->payment_date ? Carbon::parse($row->payment_date)->format('Y-m-d') : '',
               'amount'             => (float) $row->amount,
               'payment_mode'       => $row->payment_mode,
               'reference_no'       => $row->reference_no,
               'payment_type'       => $row->payment_type,
               'remarks'            => $row->remarks,
            ]));

            $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
            $html .= '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editPaymentBtn" data-payment="' . $payload . '" title="Edit" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6" aria-hidden="true"></i></button>';
            $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deletePaymentBtn" data-id="' . $row->id . '" title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6" aria-hidden="true"></i></button>';
            $html .= '</div>';
            return $html;
         })
         ->with([
            'summary' => [
               'total_contract' => number_format($totalContract, 2),
               'total_received' => number_format($totalReceived, 2),
               'total_pending'  => number_format($totalPending, 2),
            ],
         ])
         ->rawColumns(['receipt_col', 'project_col', 'date_col', 'account_col', 'amount_col', 'action'])
         ->make(true);
   }

   /**
    * Store New Project Payment Receipt, Update Company Account Balance & Log ba_transactions
    */
   public function store(Request $request): JsonResponse
   {
      $user = auth()->user();
      $companyId = (int) $user->company_id;

      $request->merge([
         'company_account_id' => $request->filled('company_account_id') ? (int) $request->company_account_id : null,
         'receipt_no'         => $request->filled('receipt_no') ? strtoupper(trim($request->receipt_no)) : null,
         'reference_no'       => $request->filled('reference_no') ? trim($request->reference_no) : null,
         'payment_type'       => $request->filled('payment_type') ? trim($request->payment_type) : null,
         'remarks'            => $request->filled('remarks') ? trim($request->remarks) : null,
      ]);

      $request->validate([
         'project_id' => [
            'required',
            'integer',
            Rule::exists('projects', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
         ],
         'company_account_id' => [
            'required',
            'integer',
            Rule::exists('ba_company_accounts', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
         ],
         'receipt_no'   => 'nullable|string|max:60',
         'payment_date' => 'required|date',
         'amount'       => 'required|numeric|min:0.01|max:9999999999999.99',
         'payment_mode' => 'required|string|in:Bank Transfer,NEFT/RTGS/IMPS,UPI,Cheque,Cash,Other',
         'reference_no' => 'nullable|string|max:100',
         'payment_type' => 'nullable|string|max:40',
         'remarks'      => 'nullable|string|max:1000',
      ]);

      try {
         $warning = null;

         $payment = DB::transaction(function () use ($request, $companyId, $user, &$warning) {
            $project = Project::where('company_id', $companyId)
               ->lockForUpdate()
               ->findOrFail($request->project_id);

            $account = BaCompanyAccount::where('company_id', $companyId)
               ->lockForUpdate()
               ->findOrFail((int) $request->company_account_id);

            $isCashMode = $request->payment_mode === 'Cash';
            $isSystemCashAccount = (bool) $account->is_system_default || (int) $account->account_type === BaCompanyAccount::TYPE_CASH;

            if (! $isCashMode && $isSystemCashAccount) {
               throw new \RuntimeException('Default cash account can only be selected when Payment Mode is Cash.');
            }

            if ((int) $account->status !== 1) {
               throw new \RuntimeException('Selected account is inactive.');
            }

            $amount = round((float) $request->amount, 2);

            $receiptNo = $request->receipt_no;
            if (!$receiptNo) {
               $datePart = Carbon::parse($request->payment_date)->format('Ymd');
               $receiptNo = 'RCP-' . $datePart . '-' . strtoupper(Str::random(4));
            }

            $created = ProjectPayment::create([
               'company_id'         => $companyId,
               'project_id'         => $project->id,
               'company_account_id' => $account->id,
               'received_by'        => $user->id,
               'receipt_no'         => $receiptNo,
               'payment_date'       => $request->payment_date,
               'amount'             => $amount,
               'payment_mode'       => $request->payment_mode,
               'reference_no'       => $request->reference_no,
               'payment_type'       => $request->payment_type,
               'remarks'            => $request->remarks,
            ]);

            $account->current_balance = round((float) $account->current_balance + $amount, 2);
            $account->save();

            $this->createBaTransaction(
               companyId: $companyId,
               bankAccountId: $account->id,
               projectId: $project->id,
               type: 1,
               sourceModule: 'ps_project_payment',
               referenceId: $created->id,
               amount: $amount,
               balanceAfter: (float) $account->current_balance,
               transactionDate: $request->payment_date,
               paymentMode: $request->payment_mode,
               referenceNo: $request->reference_no,
               notes: $request->remarks ?: ('Client payment receipt ' . $receiptNo . ' (' . $project->project_name . ')'),
               createdBy: $user->id
            );

            if ($project->contract_value !== null) {
               $totalReceivedAfter = (float) ProjectPayment::where('project_id', $project->id)->sum('amount');
               $contractVal = (float) $project->contract_value;
               if ($totalReceivedAfter > $contractVal) {
                  $excess = number_format($totalReceivedAfter - $contractVal, 2);
                  $warning = "Payment saved, but total received exceeds contract value by ₹{$excess} (possible extra work/variation).";
               }
            }

            return $created;
         });

         return response()->json([
            'status'  => 'success',
            'message' => 'Project payment recorded successfully.',
            'warning' => $warning,
            'data'    => $payment,
         ]);
      } catch (\Throwable $e) {
         return response()->json([
            'status'  => 'error',
            'message' => 'Failed to record payment: ' . $e->getMessage(),
         ], 422);
      }
   }

   /**
    * Update Existing Project Payment, Reconcile Company Account Balance & Log ba_transactions
    */
   public function update(Request $request, int $id): JsonResponse
   {
      $user = auth()->user();
      $companyId = (int) $user->company_id;

      $request->merge([
         'company_account_id' => $request->filled('company_account_id') ? (int) $request->company_account_id : null,
         'receipt_no'         => $request->filled('receipt_no') ? strtoupper(trim($request->receipt_no)) : null,
         'reference_no'       => $request->filled('reference_no') ? trim($request->reference_no) : null,
         'payment_type'       => $request->filled('payment_type') ? trim($request->payment_type) : null,
         'remarks'            => $request->filled('remarks') ? trim($request->remarks) : null,
      ]);

      $request->validate([
         'project_id' => [
            'required',
            'integer',
            Rule::exists('projects', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
         ],
         'company_account_id' => [
            'required',
            'integer',
            Rule::exists('ba_company_accounts', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
         ],
         'receipt_no'   => 'nullable|string|max:60',
         'payment_date' => 'required|date',
         'amount'       => 'required|numeric|min:0.01|max:9999999999999.99',
         'payment_mode' => 'required|string|in:Bank Transfer,NEFT/RTGS/IMPS,UPI,Cheque,Cash,Other',
         'reference_no' => 'nullable|string|max:100',
         'payment_type' => 'nullable|string|max:40',
         'remarks'      => 'nullable|string|max:1000',
      ]);

      try {
         $warning = null;

         DB::transaction(function () use ($request, $companyId, $user, $id, &$warning) {
            $payment = ProjectPayment::where('company_id', $companyId)
               ->lockForUpdate()
               ->findOrFail($id);

            $newAccount = BaCompanyAccount::where('company_id', $companyId)
               ->lockForUpdate()
               ->findOrFail((int) $request->company_account_id);

            $isCashMode = $request->payment_mode === 'Cash';
            $isSystemCashAccount = (bool) $newAccount->is_system_default || (int) $newAccount->account_type === BaCompanyAccount::TYPE_CASH;

            if (! $isCashMode && $isSystemCashAccount) {
               throw new \RuntimeException('Default cash account can only be selected when Payment Mode is Cash.');
            }

            $oldAmount = round((float) $payment->amount, 2);
            $oldAccountId = $payment->company_account_id ? (int) $payment->company_account_id : null;

            $newAmount = round((float) $request->amount, 2);
            $newAccountId = (int) $newAccount->id;
            $newProjectId = (int) $request->project_id;
            $newReceiptNo = $request->receipt_no ?: $payment->receipt_no;

            $payment->update([
               'project_id'         => $newProjectId,
               'company_account_id' => $newAccountId,
               'receipt_no'         => $newReceiptNo,
               'payment_date'       => $request->payment_date,
               'amount'             => $newAmount,
               'payment_mode'       => $request->payment_mode,
               'reference_no'       => $request->reference_no,
               'payment_type'       => $request->payment_type,
               'remarks'            => $request->remarks,
            ]);

            if ($oldAccountId === $newAccountId) {
               $diff = round($newAmount - $oldAmount, 2);
               $newAccount->current_balance = round((float) $newAccount->current_balance + $diff, 2);
               $newAccount->save();

               $tx = BaTransaction::where('company_id', $companyId)
                  ->where('bank_account_id', $newAccount->id)
                  ->where('source_module', 'ps_project_payment')
                  ->where('reference_id', $payment->id)
                  ->latest('id')
                  ->first();

               if ($tx) {
                  $tx->update([
                     'project_id'       => $newProjectId,
                     'amount'           => $newAmount,
                     'balance_after'    => round((float) $tx->balance_after + $diff, 2),
                     'transaction_date' => $request->payment_date,
                     'payment_mode'     => $this->mapPaymentModeCode($request->payment_mode),
                     'reference_no'     => $request->reference_no,
                     'notes'            => $request->remarks ?: ('Client payment receipt ' . ($newReceiptNo ?? ('#' . $payment->id))),
                  ]);
               } else {
                  $this->createBaTransaction(
                     companyId: $companyId,
                     bankAccountId: $newAccount->id,
                     projectId: $newProjectId,
                     type: 1,
                     sourceModule: 'ps_project_payment',
                     referenceId: $payment->id,
                     amount: $newAmount,
                     balanceAfter: (float) $newAccount->current_balance,
                     transactionDate: $request->payment_date,
                     paymentMode: $request->payment_mode,
                     referenceNo: $request->reference_no,
                     notes: $request->remarks ?: ('Client payment receipt ' . ($newReceiptNo ?? ('#' . $payment->id))),
                     createdBy: $user->id
                  );
               }
            } else {
               if ($oldAccountId) {
                  $oldAcc = BaCompanyAccount::where('company_id', $companyId)
                     ->lockForUpdate()
                     ->find($oldAccountId);
                  if ($oldAcc) {
                     $oldAcc->current_balance = round((float) $oldAcc->current_balance - $oldAmount, 2);
                     $oldAcc->save();

                     $this->createBaTransaction(
                        companyId: $companyId,
                        bankAccountId: $oldAcc->id,
                        projectId: $newProjectId,
                        type: 2,
                        sourceModule: 'ps_project_payment_reversal',
                        referenceId: $payment->id,
                        amount: $oldAmount,
                        balanceAfter: (float) $oldAcc->current_balance,
                        transactionDate: $request->payment_date,
                        paymentMode: $payment->payment_mode,
                        referenceNo: $payment->reference_no,
                        notes: 'Account switched on receipt ' . ($newReceiptNo ?? ('#' . $payment->id)),
                        createdBy: $user->id
                     );
                  }
               }

               $newAccount->current_balance = round((float) $newAccount->current_balance + $newAmount, 2);
               $newAccount->save();

               $this->createBaTransaction(
                  companyId: $companyId,
                  bankAccountId: $newAccount->id,
                  projectId: $newProjectId,
                  type: 1,
                  sourceModule: 'ps_project_payment',
                  referenceId: $payment->id,
                  amount: $newAmount,
                  balanceAfter: (float) $newAccount->current_balance,
                  transactionDate: $request->payment_date,
                  paymentMode: $request->payment_mode,
                  referenceNo: $request->reference_no,
                  notes: $request->remarks ?: ('Client payment receipt ' . ($newReceiptNo ?? ('#' . $payment->id))),
                  createdBy: $user->id
               );
            }

            $project = Project::where('company_id', $companyId)->find($newProjectId);
            if ($project && $project->contract_value !== null) {
               $totalReceivedAfter = (float) ProjectPayment::where('project_id', $project->id)->sum('amount');
               $contractVal = (float) $project->contract_value;
               if ($totalReceivedAfter > $contractVal) {
                  $excess = number_format($totalReceivedAfter - $contractVal, 2);
                  $warning = "Payment updated, but total received exceeds contract value by ₹{$excess}.";
               }
            }
         });

         return response()->json([
            'status'  => 'success',
            'message' => 'Project payment updated successfully.',
            'warning' => $warning,
         ]);
      } catch (\Throwable $e) {
         return response()->json([
            'status'  => 'error',
            'message' => 'Failed to update payment: ' . $e->getMessage(),
         ], 422);
      }
   }

   /**
    * Delete Project Payment, Revert Company Account Balance & Log ba_transactions
    */
   public function destroy(int $id): JsonResponse
   {
      $user = auth()->user();
      $companyId = (int) $user->company_id;

      try {
         DB::transaction(function () use ($companyId, $user, $id) {
            $payment = ProjectPayment::where('company_id', $companyId)
               ->lockForUpdate()
               ->findOrFail($id);

            $amount = round((float) $payment->amount, 2);
            $accountId = $payment->company_account_id ? (int) $payment->company_account_id : null;
            $projectId = $payment->project_id ? (int) $payment->project_id : null;
            $receiptLabel = $payment->receipt_no ?? ('#' . $payment->id);

            if ($accountId) {
               $account = BaCompanyAccount::where('company_id', $companyId)
                  ->lockForUpdate()
                  ->find($accountId);
               if ($account) {
                  $account->current_balance = round((float) $account->current_balance - $amount, 2);
                  $account->save();

                  $this->createBaTransaction(
                     companyId: $companyId,
                     bankAccountId: $account->id,
                     projectId: $projectId,
                     type: 2,
                     sourceModule: 'ps_project_payment_reversal',
                     referenceId: $payment->id,
                     amount: $amount,
                     balanceAfter: (float) $account->current_balance,
                     transactionDate: now()->toDateString(),
                     paymentMode: $payment->payment_mode,
                     referenceNo: $payment->reference_no,
                     notes: 'Reversal on deleting receipt ' . $receiptLabel,
                     createdBy: $user->id
                  );
               }
            }

            $payment->delete();
         });

         return response()->json([
            'status'  => 'success',
            'message' => 'Project payment deleted successfully.',
         ]);
      } catch (\Throwable $e) {
         return response()->json([
            'status'  => 'error',
            'message' => 'Failed to delete payment: ' . $e->getMessage(),
         ], 500);
      }
   }

   /**
    * Export Project Payments / Receipts to PDF
    */
   public function exportPdf(Request $request)
   {
      $companyId = (int) auth()->user()->company_id;
      $projectId = $request->integer('project_id') ?: null;

      $query = ProjectPayment::with(['project', 'companyAccount', 'receivedBy'])
         ->where('company_id', $companyId)
         ->orderByDesc('payment_date')
         ->orderByDesc('id');

      $selectedProject = null;
      if ($projectId) {
         $selectedProject = Project::where('company_id', $companyId)->find($projectId);
         if ($selectedProject) {
            $query->where('project_id', $selectedProject->id);
         }
      }

      $payments = $query->get();
      $totalAmount = (float) $payments->sum('amount');
      $company = Company::find($companyId);

      $data = [
         'payments'        => $payments,
         'totalAmount'     => $totalAmount,
         'selectedProject' => $selectedProject,
         'company_name'    => $company ? $company->company_name : 'OMSystem Portal',
         'company_logo'    => $company ? $company->company_logo : 'assets/img/main-logo.png',
      ];

      $pdf = Pdf::loadView('ps.pdf.project_payments', $data);
      $fileSuffix = $selectedProject ? ('_Project_' . $selectedProject->id) : '';
      return $pdf->download('Project_Payments' . $fileSuffix . '_' . date('Ymd_His') . '.pdf');
   }

   private function mapPaymentModeCode(?string $mode): ?int
   {
      return match ($mode) {
         'Cash'           => 1,
         'UPI'            => 2,
         'NEFT/RTGS/IMPS' => 3,
         'Cheque'         => 4,
         'Bank Transfer'  => 5,
         default          => null,
      };
   }

   private function createBaTransaction(
      int $companyId,
      int $bankAccountId,
      ?int $projectId,
      int $type,
      string $sourceModule,
      int $referenceId,
      float $amount,
      float $balanceAfter,
      string $transactionDate,
      ?string $paymentMode,
      ?string $referenceNo,
      ?string $notes,
      ?int $createdBy
   ): BaTransaction {
      return BaTransaction::create([
         'company_id'       => $companyId,
         'bank_account_id'  => $bankAccountId,
         'project_id'       => $projectId,
         'type'             => $type,
         'source_module'    => $sourceModule,
         'reference_id'     => $referenceId,
         'amount'           => round($amount, 2),
         'balance_after'    => round($balanceAfter, 2),
         'transaction_date' => $transactionDate,
         'payment_mode'     => $this->mapPaymentModeCode($paymentMode),
         'reference_no'     => $referenceNo,
         'notes'            => $notes,
         'created_by'       => $createdBy,
      ]);
   }
}
