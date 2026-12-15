<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BaPaymentMode extends Model
{
    protected $table = 'ba_payment_modes';

    protected $fillable = [
        'company_id',
        'company_account_id',
        'payment_mode',
    ];

    public const AVAILABLE_MODES = [
        'Cash'           => 'Cash',
        'UPI'            => 'UPI',
        'Cheque'         => 'Cheque',
        'NEFT/RTGS/IMPS' => 'NEFT / RTGS / IMPS',
        'Bank Transfer'  => 'Bank Transfer',
    ];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function companyAccount(): BelongsTo
    {
        return $this->belongsTo(BaCompanyAccount::class, 'company_account_id');
    }
}
