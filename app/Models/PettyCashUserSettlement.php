<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PettyCashUserSettlement extends Model
{
    use HasFactory;

    public const TYPE_CREDIT = 1; // (+)
    public const TYPE_DEBIT  = 2; // (-)

    public const TYPE_LABELS = [
        self::TYPE_CREDIT => 'Credit (+)',
        self::TYPE_DEBIT  => 'Debit (-)',
    ];

    protected $table = 'petty_cash_user_settlements';

    protected $fillable = [
        'company_id',
        'user_id',
        'settlement_amount',
        'adjustment_type',
        'settlement_date',
    ];

    protected $casts = [
        'company_id'        => 'integer',
        'user_id'           => 'integer',
        'settlement_amount' => 'decimal:2',
        'adjustment_type'   => 'integer',
        'settlement_date'   => 'date',
    ];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getSignedAmountAttribute(): float
    {
        $amount = (float) $this->settlement_amount;

        return (int) $this->adjustment_type === self::TYPE_DEBIT
            ? -$amount
            : $amount;
    }
}
