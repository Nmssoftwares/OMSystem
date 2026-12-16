<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VhExpense extends Model
{
    public const CATEGORIES = [
        'Servicing',
        'Tyre & Tube',
        'Spare Parts',
        'Repair',
        'Insurance / Fitness / PUC',
        'Rent / Hire',
        'Other',
    ];

    protected $table = 'vh_expenses';

    protected $fillable = [
        'company_id',
        'vehicle_id',
        'project_id',
        'expense_date',
        'expense_category',
        'amount',
        'vendor_name',
        'bill_no',
        'meter_at_service',
        'payment_mode',
        'ba_company_account_id',
        'ba_transaction_id',
        'petty_cash_transaction_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'expense_date'     => 'date',
        'amount'           => 'decimal:2',
        'meter_at_service' => 'decimal:2',
    ];

    public function scopeForCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(VhVehicle::class, 'vehicle_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BaCompanyAccount::class, 'ba_company_account_id');
    }
}
