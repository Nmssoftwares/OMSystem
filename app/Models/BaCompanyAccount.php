<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaCompanyAccount extends Model
{
    use HasFactory;

    public const TYPE_CURRENT = 1;
    public const TYPE_SAVINGS = 2;
    public const TYPE_OD      = 3;

    public const ACCOUNT_TYPES = [
        self::TYPE_CURRENT => 'Current',
        self::TYPE_SAVINGS => 'Savings',
        self::TYPE_OD      => 'OD',
    ];

    protected $table = 'ba_company_accounts';

    protected $fillable = [
        'company_id',
        'bank_name',
        'account_holder_name',
        'account_number',
        'ifsc_code',
        'branch_name',
        'account_type',
        'opening_balance',
        'current_balance',
        'is_default',
        'status',
        'notes',
    ];

    protected $casts = [
        'account_type'    => 'integer',
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_default'      => 'boolean',
        'status'          => 'integer',
    ];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 1);
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function transactions()
    {
        return $this->hasMany(BaTransaction::class, 'bank_account_id');
    }

    public function vendorPayments()
    {
        return $this->hasMany(AmVendorPayment::class, 'bank_account_id');
    }

    public function paymentModes()
    {
        return $this->hasMany(BaPaymentMode::class, 'company_account_id');
    }
}
