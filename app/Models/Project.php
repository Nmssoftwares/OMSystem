<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'company_id',
        'project_type_id',
        'site_incharge_id',
        'project_name',
        'project_label',
        'owner_name',
        'owner_label',
        'contract_value',
        'project_address',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'contract_value' => 'decimal:2',
        'start_date'     => 'date:Y-m-d',
        'end_date'       => 'date:Y-m-d',
        'status'         => 'integer',
    ];

    public function projectType(): BelongsTo
    {
        return $this->belongsTo(ProjectType::class, 'project_type_id');
    }

    public function siteIncharge(): BelongsTo
    {
        return $this->belongsTo(User::class, 'site_incharge_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ProjectPayment::class, 'project_id');
    }

    public function clientBills(): HasMany
    {
        return $this->hasMany(CbBill::class, 'project_id')
            ->where('cb_bills.company_id', auth()->user()->company_id);
    }

    public function getReceivedAmountAttribute(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments->sum('amount');
        }

        return (float) $this->payments()->sum('amount');
    }

    public function getPendingBalanceAttribute(): ?float
    {
        if ($this->contract_value === null) {
            return null;
        }

        return max(0.0, (float) $this->contract_value - $this->received_amount);
    }
}
