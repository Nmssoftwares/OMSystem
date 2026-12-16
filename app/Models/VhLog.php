<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'start_meter',
        'end_meter',
        'meter_run',
        'fuel_liters',
        'fuel_rate',
        'fuel_amount',
        'fuel_type',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'log_date'    => 'date',
        'start_meter' => 'decimal:2',
        'end_meter'   => 'decimal:2',
        'meter_run'   => 'decimal:2',
        'fuel_liters' => 'decimal:2',
        'fuel_rate'   => 'decimal:2',
        'fuel_amount' => 'decimal:2',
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

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
