<?php

namespace App\Http\Controllers\Ba;

use App\Http\Controllers\Controller;
use App\Models\BaCompanyAccount;
use App\Models\BaPaymentMode;
use App\Models\BaTransaction;
use App\Models\Company;
use App\Models\MasterBank;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class CompanyAccountController extends Controller
{
    private const IFSC_REGEX = '/^[A-Z]{4}0[A-Z0-9]{6}$/';

    private const RTX_PAYMENT_MODES = [
        1 => 'Cash',
        2 => 'UPI',
        3 => 'Bank Transfer',
        4 => 'Cheque',
    ];

    private static function resolveLedgerPaymentModeId(mixed $modeValue, int $fallbackId): int
    {
        if (is_numeric($modeValue)) {
            $intVal = (int) $modeValue;
            if (array_key_exists($intVal, self::RTX_PAYMENT_MODES)) {
                return $intVal;
            }
            if (array_key_exists($intVal, BaTransaction::PAYMENT_MODES)) {
                return $intVal;
            }
        }

        if (is_string($modeValue) && trim($modeValue) !== '') {
            $normalized = strtolower(trim($modeValue));

            foreach (self::RTX_PAYMENT_MODES as $code => $label) {
                if (strtolower($label) === $normalized) {
                    return (int) $code;
                }
            }

            foreach (BaTransaction::PAYMENT_MODES as $code => $label) {
                if (strtolower($label) === $normalized) {
                    return (int) $code;
                }
            }
        }

        return $fallbackId;
    }

    private static function isModeAllowedForAccount(BaCompanyAccount $account, int $modeId): bool
    {
        if ((bool) $account->is_system_default && $modeId === 1) {
            return true;
        }

        $savedModes = $account->paymentModes->pluck('payment_mode')->filter()->values()->all();
        if (empty($savedModes)) {
            return true;
        }

        $modeLabel = strtolower((string) (self::RTX_PAYMENT_MODES[$modeId] ?? BaTransaction::PAYMENT_MODES[$modeId] ?? ''));
        $normalizedSaved = array_map(fn($m) => strtolower(trim((string) $m)), $savedModes);

        return in_array(strtolower((string) $modeId), $normalizedSaved, true)
            || ($modeLabel !== '' && in_array($modeLabel, $normalizedSaved, true));
    }

    private static function ensureDefaultCashAccount(int $companyId): BaCompanyAccount
    {
        $cashAccount = BaCompanyAccount::forCompany($companyId)
            ->where('is_system_default', true)
            ->lockForUpdate()
            ->first();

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

        return BaCompanyAccount::forCompany($companyId)
            ->where('id', $account->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function index(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $data['title'] = 'Bank Accounts - Manage Accounts';
        $data['masterBanks'] = MasterBank::where('is_active', true)
            ->where(function ($q) use ($companyId) {
                $q->where('company_id', MasterBank::GLOBAL_COMPANY_ID)
                    ->orWhere('company_id', $companyId);
            })
            ->orderBy('name', 'asc')
            ->get();

        $data['availablePaymentModes'] = BaPaymentMode::AVAILABLE_MODES;
        $data['ledgerPaymentModes'] = self::RTX_PAYMENT_MODES;

        return view('ba.view_company_accounts', $data);
    }

    public function datatable(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $accounts = BaCompanyAccount::with('paymentModes')->forCompany($companyId);

        return DataTables::of($accounts)
            ->addColumn('bank_details', function ($row) {
                $defaultBadge = $row->is_default
                    ? ' <span class="badge bg-info text-dark ms-1">Default</span>'
                    : '';
                $systemCashBadge = $row->is_system_default
                    ? ' <span class="badge bg-warning-subtle text-dark border ms-1">Default Cash</span>'
                    : '';
                $branch = $row->branch_name
                    ? '<div class="text-muted small">Branch: ' . e($row->branch_name) . '</div>'
                    : '';

                $modes = $row->paymentModes->pluck('payment_mode')->filter()->values();
                $modesHtml = '';
                if ($modes->isNotEmpty()) {
                    $badges = $modes->map(function ($m) {
                        $label = BaPaymentMode::AVAILABLE_MODES[$m] ?? $m;
                        return '<span class="badge bg-light text-dark border fw-normal">' . e($label) . '</span>';
                    })->implode(' ');
                    $modesHtml = '<div class="d-flex flex-wrap gap-1 mt-1">' . $badges . '</div>';
                } elseif ($row->is_system_default) {
                    $modesHtml = '<div class="d-flex flex-wrap gap-1 mt-1"><span class="badge bg-light text-dark border fw-normal">Cash</span></div>';
                } else {
                    $modesHtml = '<div class="text-muted small mt-1">No payment modes set</div>';
                }

                return '<div class="fw-bold text-dark">' . e($row->bank_name) . $defaultBadge . $systemCashBadge . '</div>' . $branch . $modesHtml;
            })
            ->addColumn('account_info', function ($row) {
                $holder = '<div class="fw-semibold text-dark">' . e($row->account_holder_name) . '</div>';
                $accNo = '<div class="small text-muted">A/C: <span class="fw-medium text-dark">' . e($row->account_number) . '</span></div>';
                $meta = [];
                $typeLabel = BaCompanyAccount::ACCOUNT_TYPES[(int) $row->account_type] ?? null;
                if ($typeLabel) {
                    $meta[] = e($typeLabel);
                }
                if ($row->ifsc_code) {
                    $meta[] = 'IFSC: ' . e($row->ifsc_code);
                }
                $metaLine = count($meta) ? '<div class="small text-muted">' . implode(' | ', $meta) . '</div>' : '';

                return $holder . $accNo . $metaLine;
            })
            ->addColumn('opening_bal_formatted', function ($row) {
                return '<span class="text-secondary fw-semibold">₹ ' . number_format((float) ($row->opening_balance ?? 0), 2) . '</span>';
            })
            ->addColumn('current_bal_formatted', function ($row) {
                return '<span class="fw-bold text-success">₹ ' . number_format((float) ($row->current_balance ?? 0), 2) . '</span>';
            })
            ->addColumn('status_badge', function ($row) {
                if ((bool) $row->is_system_default) {
                    return '<span class="badge bg-success-subtle text-success border">Active</span>';
                }

                $checked = (int) $row->status === 1 ? 'checked' : '';

                return '<div class="form-check form-switch d-flex justify-content-center align-items-center mb-0">
                    <input class="form-check-input status-toggle" type="checkbox" data-id="' . $row->id . '" ' . $checked . ' aria-label="Toggle bank account status" style="cursor:pointer; width:38px; height:20px;">
                </div>';
            })
            ->addColumn('action', function ($row) {
                $modesJson = e(json_encode($row->paymentModes->pluck('payment_mode')->filter()->values()->all()));
                $accountLabel = e($row->bank_name . ' - ' . $row->account_number);
                $balanceVal = e(number_format((float) ($row->current_balance ?? 0), 2, '.', ''));
                $isSystemDefault = (bool) $row->is_system_default;

                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<button type="button" class="btn btn-sm btn-outline-success rounded-circle recordTxBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-label="' . $accountLabel . '" '
                    . 'data-balance="' . $balanceVal . '" '
                    . 'data-modes="' . $modesJson . '" '
                    . 'data-is_system_default="' . ($isSystemDefault ? 1 : 0) . '" '
                    . 'title="Record Transaction" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-arrow-left-right fs-6" aria-hidden="true"></i></button>';

                if (! $isSystemDefault) {
                    $html .= '<button type="button" class="btn btn-sm btn-outline-secondary rounded-circle paymentModeBtn" '
                        . 'data-id="' . $row->id . '" '
                        . 'data-label="' . $accountLabel . '" '
                        . 'data-modes="' . $modesJson . '" '
                        . 'title="Payment Modes" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-wallet2 fs-6" aria-hidden="true"></i></button>';
                }

                $html .= '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle editAccountBtn" '
                    . 'data-id="' . $row->id . '" '
                    . 'data-bank_name="' . e($row->bank_name) . '" '
                    . 'data-account_holder_name="' . e($row->account_holder_name) . '" '
                    . 'data-account_number="' . e($row->account_number) . '" '
                    . 'data-ifsc_code="' . e($row->ifsc_code ?? '') . '" '
                    . 'data-branch_name="' . e($row->branch_name ?? '') . '" '
                    . 'data-account_type="' . ($row->account_type ?? '') . '" '
                    . 'data-is_default="' . ($row->is_default ? 1 : 0) . '" '
                    . 'data-is_system_default="' . ($isSystemDefault ? 1 : 0) . '" '
                    . 'data-notes="' . e($row->notes ?? '') . '" '
                    . 'title="Edit" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6" aria-hidden="true"></i></button>';

                if (! $isSystemDefault) {
                    $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteAccountBtn" '
                        . 'data-id="' . $row->id . '" '
                        . 'title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6" aria-hidden="true"></i></button>';
                }

                $html .= '</div>';

                return $html;
            })
            ->rawColumns(['bank_details', 'account_info', 'opening_bal_formatted', 'current_bal_formatted', 'status_badge', 'action'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        if ($request->filled('ifsc_code')) {
            $request->merge([
                'ifsc_code' => strtoupper(preg_replace('/\s+/', '', (string) $request->ifsc_code)),
            ]);
        }

        $validated = $request->validate([
            'bank_name'           => 'required|string|max:150',
            'account_holder_name' => 'required|string|max:150',
            'account_number'      => [
                'required',
                'string',
                'max:50',
                Rule::unique('ba_company_accounts', 'account_number')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId);
                }),
            ],
            'ifsc_code'           => ['nullable', 'string', 'size:11', 'regex:' . self::IFSC_REGEX],
            'branch_name'         => 'nullable|string|max:150',
            'account_type'        => ['nullable', 'integer', Rule::in([
                BaCompanyAccount::TYPE_CURRENT,
                BaCompanyAccount::TYPE_SAVINGS,
                BaCompanyAccount::TYPE_OD,
            ])],
            'opening_balance'     => 'nullable|numeric|min:0',
            'is_default'          => 'nullable|boolean',
            'notes'               => 'nullable|string|max:1000',
        ], [
            'ifsc_code.size'  => 'IFSC code must be exactly 11 characters.',
            'ifsc_code.regex' => 'Invalid IFSC code. 5th character must be 0.',
        ]);

        DB::beginTransaction();
        try {
            $isDefault = $request->boolean('is_default');
            $openingBalance = (float) ($validated['opening_balance'] ?? 0);
            $accountType = !empty($validated['account_type']) ? (int) $validated['account_type'] : null;

            if ($isDefault) {
                BaCompanyAccount::forCompany($companyId)->update(['is_default' => false]);
            }

            $account = BaCompanyAccount::create([
                'company_id'          => $companyId,
                'bank_name'           => trim($validated['bank_name']),
                'account_holder_name' => trim($validated['account_holder_name']),
                'account_number'      => trim($validated['account_number']),
                'ifsc_code'           => !empty($validated['ifsc_code']) ? $validated['ifsc_code'] : null,
                'branch_name'         => !empty($validated['branch_name']) ? trim($validated['branch_name']) : null,
                'account_type'        => $accountType,
                'opening_balance'     => $openingBalance,
                'current_balance'     => $openingBalance,
                'is_default'          => $isDefault,
                'is_system_default'   => false,
                'status'              => 1,
                'notes'               => $validated['notes'] ?? null,
            ]);

            if ($openingBalance > 0) {
                BaTransaction::create([
                    'company_id'       => $companyId,
                    'bank_account_id'  => $account->id,
                    'type'             => BaTransaction::TYPE_CREDIT,
                    'source_module'    => BaTransaction::SOURCE_OPENING,
                    'reference_id'     => $account->id,
                    'amount'           => $openingBalance,
                    'balance_after'    => $openingBalance,
                    'transaction_date' => now()->toDateString(),
                    'payment_mode'     => null,
                    'reference_no'     => null,
                    'notes'            => 'Opening balance entry',
                    'created_by'       => auth()->id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Bank account added successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to add bank account.',
            ], 500);
        }
    }

    public function storeTransaction(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        if ($request->filled('purpose')) {
            $request->merge(['purpose' => trim((string) $request->purpose)]);
        }

        if (!$request->filled('transaction_date')) {
            $request->merge(['transaction_date' => now()->toDateString()]);
        }

        $allowedModeKeys = array_unique(array_merge(
            array_keys(self::RTX_PAYMENT_MODES),
            array_keys(BaTransaction::PAYMENT_MODES)
        ));

        $validated = $request->validate([
            'type'             => ['required', 'integer', Rule::in([BaTransaction::TYPE_CREDIT, BaTransaction::TYPE_DEBIT])],
            'payment_mode'     => ['required', Rule::in($allowedModeKeys)],
            'purpose'          => 'required|string|max:150',
            'amount'           => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'deduct_from_cash' => 'nullable|boolean',
            'party_name'       => 'nullable|string|max:150',
            'due_date'         => 'nullable|date',
            'reference_no'     => 'nullable|string|max:100',
            'notes'            => 'nullable|string|max:1000',
        ], [
            'type.required'         => 'Please select an entry type.',
            'payment_mode.required' => 'Please select a payment mode.',
            'purpose.required'      => 'Category / Purpose is required.',
        ]);

        DB::beginTransaction();
        try {
            $account = BaCompanyAccount::with('paymentModes')
                ->forCompany($companyId)
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $account->status !== 1) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Cannot record transaction on an inactive bank account.',
                ], 422);
            }

            $type = (int) $validated['type'];
            $modeId = self::resolveLedgerPaymentModeId($validated['payment_mode'], 1);

            if ($type === BaTransaction::TYPE_DEBIT && !self::isModeAllowedForAccount($account, $modeId)) {
                DB::rollBack();

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Selected payment mode is not enabled for this bank account.',
                ], 422);
            }

            $amount = round((float) $validated['amount'], 2);
            $currentBalance = round((float) $account->current_balance, 2);
            $isCashMode = $modeId === 1;
            $transferToDefaultCash = ($type === BaTransaction::TYPE_DEBIT && $isCashMode && ! (bool) $account->is_system_default);
            $deductFromDefaultCash = ($type === BaTransaction::TYPE_CREDIT && $isCashMode && ! (bool) $account->is_system_default && $request->boolean('deduct_from_cash'));

            $defaultCashAccount = null;
            $cashCurrentBalance = 0.00;
            $cashNewBalance = 0.00;

            if ($transferToDefaultCash || $deductFromDefaultCash) {
                $defaultCashAccount = self::ensureDefaultCashAccount($companyId);
                if ((int) $defaultCashAccount->status !== 1) {
                    DB::rollBack();

                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Default cash account is inactive.',
                    ], 422);
                }

                $cashCurrentBalance = round((float) $defaultCashAccount->current_balance, 2);

                if ($deductFromDefaultCash) {
                    if ($amount > $cashCurrentBalance) {
                        DB::rollBack();

                        return response()->json([
                            'status'  => 'error',
                            'message' => 'Insufficient cash balance in default cash account. Available cash balance is ₹ ' . number_format($cashCurrentBalance, 2) . '.',
                        ], 422);
                    }
                    $cashNewBalance = round($cashCurrentBalance - $amount, 2);
                }
            }

            if ($type === BaTransaction::TYPE_CREDIT) {
                $newBalance = round($currentBalance + $amount, 2);
            } else {
                if ($amount > $currentBalance) {
                    DB::rollBack();

                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Insufficient balance. Available balance is ₹ ' . number_format($currentBalance, 2) . '.',
                    ], 422);
                }
                $newBalance = round($currentBalance - $amount, 2);
            }

            $purposeText = trim($validated['purpose']);
            $sourceModule = BaTransaction::SOURCE_MANUAL;
            if ($transferToDefaultCash) {
                $sourceModule = 'cash_withdrawal';
            } elseif ($deductFromDefaultCash) {
                $sourceModule = 'cash_deposit';
            }

            $partyName = !empty($validated['party_name']) ? trim($validated['party_name']) : null;
            $dueDate = $isCashMode ? null : (!empty($validated['due_date']) ? $validated['due_date'] : null);
            $referenceNo = $isCashMode ? null : (!empty($validated['reference_no']) ? trim($validated['reference_no']) : null);

            $noteParts = [$purposeText];
            if ($deductFromDefaultCash && $defaultCashAccount) {
                $noteParts[] = 'From: ' . $defaultCashAccount->bank_name . ' (' . $defaultCashAccount->account_number . ')';
            }
            if ($partyName) {
                $noteParts[] = 'Party: ' . $partyName;
            }
            if ($dueDate) {
                $noteParts[] = 'Due: ' . $dueDate;
            }
            if (!empty($validated['notes'])) {
                $noteParts[] = trim($validated['notes']);
            }

            $account->update(['current_balance' => $newBalance]);

            $primaryTx = BaTransaction::create([
                'company_id'       => $companyId,
                'bank_account_id'  => $account->id,
                'type'             => $type,
                'source_module'    => $sourceModule,
                'reference_id'     => null,
                'amount'           => $amount,
                'balance_after'    => $newBalance,
                'transaction_date' => $validated['transaction_date'],
                'payment_mode'     => $modeId,
                'reference_no'     => $referenceNo,
                'notes'            => implode(' | ', $noteParts),
                'created_by'       => auth()->id(),
            ]);

            if ($transferToDefaultCash && $defaultCashAccount) {
                $updatedCashBalance = round($cashCurrentBalance + $amount, 2);
                $defaultCashAccount->update(['current_balance' => $updatedCashBalance]);

                $cashCreditNotes = 'Cash withdrawal from ' . $account->bank_name . ' (' . $account->account_number . ') | ' . $purposeText;
                if ($partyName) {
                    $cashCreditNotes .= ' | Party: ' . $partyName;
                }

                BaTransaction::create([
                    'company_id'       => $companyId,
                    'bank_account_id'  => $defaultCashAccount->id,
                    'type'             => BaTransaction::TYPE_CREDIT,
                    'source_module'    => 'cash_withdrawal',
                    'reference_id'     => $primaryTx->id,
                    'amount'           => $amount,
                    'balance_after'    => $updatedCashBalance,
                    'transaction_date' => $validated['transaction_date'],
                    'payment_mode'     => 1,
                    'reference_no'     => null,
                    'notes'            => $cashCreditNotes,
                    'created_by'       => auth()->id(),
                ]);
            } elseif ($deductFromDefaultCash && $defaultCashAccount) {
                $defaultCashAccount->update(['current_balance' => $cashNewBalance]);

                $cashDebitNotes = 'Cash deposited to ' . $account->bank_name . ' (' . $account->account_number . ') | ' . $purposeText;
                if ($partyName) {
                    $cashDebitNotes .= ' | Party: ' . $partyName;
                }

                BaTransaction::create([
                    'company_id'       => $companyId,
                    'bank_account_id'  => $defaultCashAccount->id,
                    'type'             => BaTransaction::TYPE_DEBIT,
                    'source_module'    => 'cash_deposit',
                    'reference_id'     => $primaryTx->id,
                    'amount'           => $amount,
                    'balance_after'    => $cashNewBalance,
                    'transaction_date' => $validated['transaction_date'],
                    'payment_mode'     => 1,
                    'reference_no'     => null,
                    'notes'            => $cashDebitNotes,
                    'created_by'       => auth()->id(),
                ]);
            }

            DB::commit();

            $successMessage = 'Bank transaction recorded successfully.';
            if ($transferToDefaultCash) {
                $successMessage = 'Cash withdrawal recorded and credited to default cash account.';
            } elseif ($deductFromDefaultCash) {
                $successMessage = 'Cash deposit recorded and deducted from default cash account.';
            }

            return response()->json([
                'status'  => 'success',
                'message' => $successMessage,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to record bank transaction.',
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $account = BaCompanyAccount::forCompany($companyId)->findOrFail($id);
        $isSystemDefault = (bool) $account->is_system_default;

        if ($request->filled('ifsc_code')) {
            $request->merge([
                'ifsc_code' => strtoupper(preg_replace('/\s+/', '', (string) $request->ifsc_code)),
            ]);
        }

        $rules = [
            'bank_name'           => 'required|string|max:150',
            'account_holder_name' => 'required|string|max:150',
            'ifsc_code'           => ['nullable', 'string', 'size:11', 'regex:' . self::IFSC_REGEX],
            'branch_name'         => 'nullable|string|max:150',
            'is_default'          => 'nullable|boolean',
            'notes'               => 'nullable|string|max:1000',
        ];

        if ($isSystemDefault) {
            $rules['account_number'] = 'nullable|string|max:50';
            $rules['account_type'] = 'nullable|integer';
        } else {
            $rules['account_number'] = [
                'required',
                'string',
                'max:50',
                Rule::unique('ba_company_accounts', 'account_number')
                    ->where(function ($query) use ($companyId) {
                        return $query->where('company_id', $companyId);
                    })
                    ->ignore($account->id),
            ];
            $rules['account_type'] = ['nullable', 'integer', Rule::in([
                BaCompanyAccount::TYPE_CURRENT,
                BaCompanyAccount::TYPE_SAVINGS,
                BaCompanyAccount::TYPE_OD,
            ])];
        }

        $validated = $request->validate($rules, [
            'ifsc_code.size'  => 'IFSC code must be exactly 11 characters.',
            'ifsc_code.regex' => 'Invalid IFSC code. 5th character must be 0.',
        ]);

        DB::beginTransaction();
        try {
            $isDefault = $request->boolean('is_default');

            if ($isDefault) {
                BaCompanyAccount::forCompany($companyId)
                    ->where('id', '!=', $account->id)
                    ->update(['is_default' => false]);
            }

            $updateData = [
                'bank_name'           => trim($validated['bank_name']),
                'account_holder_name' => trim($validated['account_holder_name']),
                'ifsc_code'           => $isSystemDefault ? $account->ifsc_code : (!empty($validated['ifsc_code']) ? $validated['ifsc_code'] : null),
                'branch_name'         => $isSystemDefault ? $account->branch_name : (!empty($validated['branch_name']) ? trim($validated['branch_name']) : null),
                'is_default'          => $isDefault,
                'notes'               => $validated['notes'] ?? null,
            ];

            if (! $isSystemDefault) {
                $updateData['account_number'] = trim($validated['account_number']);
                $updateData['account_type'] = !empty($validated['account_type']) ? (int) $validated['account_type'] : null;
            }

            $account->update($updateData);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => $isSystemDefault ? 'Cash account details updated successfully.' : 'Bank account updated successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update bank account.',
            ], 500);
        }
    }

    public function updatePaymentModes(Request $request, int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $account = BaCompanyAccount::forCompany($companyId)->findOrFail($id);

        if ((bool) $account->is_system_default) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Payment modes cannot be changed for the default cash account.',
            ], 422);
        }

        $validated = $request->validate([
            'payment_modes'   => 'nullable|array',
            'payment_modes.*' => ['required', 'string', Rule::in(array_keys(BaPaymentMode::AVAILABLE_MODES))],
        ]);

        $selectedModes = array_values(array_unique(array_map('trim', $validated['payment_modes'] ?? [])));

        DB::beginTransaction();
        try {
            $account->paymentModes()
                ->whereNotIn('payment_mode', $selectedModes)
                ->delete();

            foreach ($selectedModes as $mode) {
                $account->paymentModes()->firstOrCreate([
                    'company_id'   => $companyId,
                    'payment_mode' => $mode,
                ]);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Payment modes updated successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update payment modes.',
            ], 500);
        }
    }

    public function updateStatus(Request $request): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;

        $request->validate([
            'id' => [
                'required',
                'integer',
                Rule::exists('ba_company_accounts', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'status' => 'required|in:0,1',
        ]);

        $account = BaCompanyAccount::forCompany($companyId)->findOrFail((int) $request->id);

        if ((bool) $account->is_system_default && (int) $request->status !== 1) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Default cash account cannot be deactivated.',
            ], 422);
        }

        $account->status = (int) $request->status;
        $account->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Status updated successfully.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $companyId = (int) auth()->user()->company_id;
        $account = BaCompanyAccount::forCompany($companyId)->findOrFail($id);

        try {
            if ((bool) $account->is_system_default) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Default system cash account cannot be deleted.',
                ], 422);
            }

            $hasTransactions = BaTransaction::where('bank_account_id', $account->id)->exists();
            $hasVendorPayments = $account->vendorPayments()->exists();

            if ($hasTransactions || $hasVendorPayments) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Cannot delete bank account with existing transactions or vendor payments. Mark it inactive instead.',
                ], 422);
            }

            $account->delete();

            return response()->json([
                'status'  => 'success',
                'message' => 'Bank account deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete bank account.',
            ], 500);
        }
    }

    public function exportPdf(Request $request)
    {
        $companyId = (int) auth()->user()->company_id;
        $accounts = BaCompanyAccount::with('paymentModes')->forCompany($companyId)->latest()->get();
        $company = Company::find($companyId);

        $data = [
            'accounts'     => $accounts,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = Pdf::loadView('ba.pdf.company_accounts_list', $data);

        return $pdf->download('Bank_Accounts_' . date('Ymd_His') . '.pdf');
    }
}
