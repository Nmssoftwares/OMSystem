<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmVendorPayment extends Model
{
    public const MODES = [
        'cash' => 'Cash',
        'upi' => 'UPI',
        'bank_transfer' => 'Bank Transfer',
        'cheque' => 'Cheque',
        'other' => 'Other',
    ];

    protected $table = 'am_vendor_payments';

    protected $fillable = [
        'company_id',
        'vendor_id',
        'asset_transaction_id',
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
}
