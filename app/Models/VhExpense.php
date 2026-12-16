<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VhExpense extends Model
{
    public const CATEGORIES = [
        'service'   => 'Regular Service',
        'repair'    => 'Breakdown / Repair',
        'tyre'      => 'Tyre & Tube',
        'spare'     => 'Spare Parts',
        'insurance' => 'Insurance / PUC / Fitness',
        'rent'      => 'Vehicle Rent / Hire',
        'other'     => 'Other Expense',
    ];

    protected $table = 'vh_expenses';

    protected $fillable = [
        'company_id',
        'vehicle_id',
        'project_id',
        'expense_date',
        'category',
        'meter_reading',
        'amount',
        'vendor_name',
        'bill_number',
        'description',
        'created_by',
    ];

    protected $casts = [
        'expense_date'  => 'date',
        'meter_reading' => 'decimal:2',
        'amount'        => 'decimal:2',
    ];

    public function scopeForCompany(Builder $query, int $companyId): Builder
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
