<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrPayroll extends Model
{
    use HasFactory;

    protected $table = 'pr_payrolls';

    public const STATUS_PENDING = 0;
    public const STATUS_PAID = 1;
    public const CARRY_FORWARD_REMARK_PREFIX = 'Carry-forward: ₹';

    public const STATUS_META = [
        self::STATUS_PENDING => [
            'label' => 'Pending / Draft',
            'badge' => 'warning text-dark',
        ],
        self::STATUS_PAID => [
            'label' => 'Paid & Settled',
            'badge' => 'success',
        ],
    ];

    public const PAYMENT_MODES = [
        'Cash',
        'Bank Transfer',
        'UPI',
        'Cheque',
    ];

    protected $fillable = [
        'company_id',
        'user_id',
        'payroll_month',
        'total_day_units',
        'daily_rate',
        'gross_amount',
        'advance_deducted',
        'bonus_amount',
        'net_payable',
        'status',
        'payment_mode',
        'bank_account_id',
        'paid_date',
        'remarks',
        'processed_by',
    ];

    protected $casts = [
        'total_day_units'  => 'float',
        'daily_rate'       => 'float',
        'gross_amount'     => 'float',
        'advance_deducted' => 'float',
        'bonus_amount'     => 'float',
        'net_payable'      => 'float',
        'status'           => 'integer',
        'paid_date'        => 'date',
    ];

    public function getRemarksAttribute(?string $remarks): ?string
    {
        if ($remarks === null) {
            return null;
        }

        return str_replace(
            ['Baki/Jama C/F: ₹', ' \vert{} '.self::CARRY_FORWARD_REMARK_PREFIX],
            [self::CARRY_FORWARD_REMARK_PREFIX, ' | '.self::CARRY_FORWARD_REMARK_PREFIX],
            $remarks,
        );
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
