<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VhLog extends Model
{
    protected $table = 'vh_logs';

    protected $fillable = [
        'company_id',
        'vehicle_id',
        'project_id',
        'driver_id',
        'log_date',
        'opening_meter',
        'closing_meter',
        'meter_diff',
        'fuel_type',
        'fuel_liters',
        'fuel_rate',
        'fuel_amount',
        'payment_mode',
        'ba_company_account_id',
        'ba_transaction_id',
        'petty_cash_transaction_id',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'log_date'      => 'date',
        'opening_meter' => 'decimal:2',
        'closing_meter' => 'decimal:2',
        'meter_diff'    => 'decimal:2',
        'fuel_liters'   => 'decimal:2',
        'fuel_rate'     => 'decimal:2',
        'fuel_amount'   => 'decimal:2',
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

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }
}
