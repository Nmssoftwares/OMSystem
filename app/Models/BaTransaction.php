<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaTransaction extends Model
{
    use HasFactory;

    public const TYPE_CREDIT = 1;
    public const TYPE_DEBIT  = 2;

    public const TYPE_LABELS = [
        self::TYPE_CREDIT => 'Credit',
        self::TYPE_DEBIT  => 'Debit',
    ];

    public const MODE_CASH          = 1;
    public const MODE_UPI           = 2;
    public const MODE_NEFT_RTGS_IMPS = 3;
    public const MODE_CHEQUE        = 4;
    public const MODE_BANK_TRANSFER = 5;

    public const PAYMENT_MODES = [
        self::MODE_CASH          => 'Cash',
        self::MODE_UPI           => 'UPI',
        self::MODE_NEFT_RTGS_IMPS => 'NEFT/RTGS/IMPS',
        self::MODE_CHEQUE        => 'Cheque',
        self::MODE_BANK_TRANSFER => 'Bank Transfer',
    ];

    public const SOURCE_OPENING                     = 'opening';
    public const SOURCE_MANUAL                      = 'manual';
    public const SOURCE_AM_VENDOR_PAYMENT           = 'am_vendor_payment';
    public const SOURCE_AM_VENDOR_PAYMENT_REVERSAL  = 'am_vendor_payment_reversal';
    public const SOURCE_PS_PROJECT_PAYMENT          = 'ps_project_payment';
    public const SOURCE_PS_PROJECT_PAYMENT_REVERSAL = 'ps_project_payment_reversal';

    public const LOCKED_SOURCE_MODULES = [
        self::SOURCE_OPENING,
        self::SOURCE_AM_VENDOR_PAYMENT,
        self::SOURCE_AM_VENDOR_PAYMENT_REVERSAL,
        self::SOURCE_PS_PROJECT_PAYMENT,
        self::SOURCE_PS_PROJECT_PAYMENT_REVERSAL,
    ];

    protected $table = 'ba_transactions';

    protected $fillable = [
        'company_id',
        'bank_account_id',
        'project_id',
        'type',
        'source_module',
        'reference_id',
        'amount',
        'balance_after',
        'transaction_date',
        'payment_mode',
        'reference_no',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'type'             => 'integer',
        'payment_mode'     => 'integer',
        'amount'           => 'decimal:2',
        'balance_after'    => 'decimal:2',
        'transaction_date' => 'date',
    ];

    public static function resolvePaymentModeId(string|int|null $mode): ?int
    {
        if ($mode === null || $mode === '') {
            return null;
        }

        if (is_numeric($mode)) {
            $intVal = (int) $mode;
            return array_key_exists($intVal, self::PAYMENT_MODES) ? $intVal : null;
        }

        $normalized = strtolower(trim((string) $mode));
        foreach (self::PAYMENT_MODES as $id => $label) {
            if (strtolower($label) === $normalized) {
                return $id;
            }
        }

        return match ($normalized) {
            'neft', 'rtgs', 'imps' => self::MODE_NEFT_RTGS_IMPS,
            'bank'                 => self::MODE_BANK_TRANSFER,
            default                => null,
        };
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function bankAccount()
    {
        return $this->belongsTo(BaCompanyAccount::class, 'bank_account_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
