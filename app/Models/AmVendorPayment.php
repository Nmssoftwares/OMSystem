<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmVendorPayment extends Model
{
    public const MODE_CASH = 1;
    public const MODE_UPI = 2;
    public const MODE_BANK_TRANSFER = 3;
    public const MODE_CHEQUE = 4;
    public const MODE_OTHER = 5;

    public const MODES = [
        self::MODE_CASH => 'Cash',
        self::MODE_UPI => 'UPI',
        self::MODE_BANK_TRANSFER => 'Bank Transfer',
        self::MODE_CHEQUE => 'Cheque',
        self::MODE_OTHER => 'Other',
    ];

    protected $table = 'am_vendor_payments';

    protected $fillable = [
        'company_id',
        'vendor_id',
        'asset_transaction_id',
        'bank_account_id',
        'bank_transaction_id',
        'amount',
        'payment_date',
        'payment_mode',
        'reference_no',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
        'payment_mode' => 'integer',
    ];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(AmVendor::class, 'vendor_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(AmAssetTransaction::class, 'asset_transaction_id');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BaCompanyAccount::class, 'bank_account_id');
    }

    public function bankTransaction(): BelongsTo
    {
        return $this->belongsTo(BaTransaction::class, 'bank_transaction_id');
    }
}
