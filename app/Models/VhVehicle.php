<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VhVehicle extends Model
{
    public const OWNERSHIP_OWNED = 'owned';
    public const OWNERSHIP_RENTED = 'rented';

    public const OWNERSHIP_TYPES = [
        self::OWNERSHIP_OWNED  => 'Owned',
        self::OWNERSHIP_RENTED => 'Rented / Hired',
    ];

    public const METER_KM = 'km';
    public const METER_HRS = 'hrs';

    public const METER_TYPES = [
        self::METER_KM  => 'Odometer (KM)',
        self::METER_HRS => 'Hour Meter (HRS)',
    ];

    protected $table = 'vh_vehicles';

    protected $fillable = [
        'company_id',
        'vehicle_number',
        'vehicle_type',
        'make_model',
        'ownership_type',
        'rent_amount',
        'rent_cycle',
        'vendor_name',
        'meter_type',
        'opening_meter',
        'current_meter',
        'project_id',
        'assigned_driver_id',
        'rc_number',
        'insurance_expiry',
        'fitness_expiry',
        'puc_expiry',
        'status',
        'notes',
    ];

    protected $casts = [
        'rent_amount'      => 'decimal:2',
        'opening_meter'    => 'decimal:2',
        'current_meter'    => 'decimal:2',
        'insurance_expiry' => 'date',
        'fitness_expiry'   => 'date',
        'puc_expiry'       => 'date',
        'status'           => 'integer',
    ];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 1);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function assignedDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_driver_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(VhLog::class, 'vehicle_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(VhExpense::class, 'vehicle_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(VhAssignment::class, 'vehicle_id');
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(VhAssignment::class, 'vehicle_id')
            ->whereNull('assigned_to')
            ->latest('assigned_from')
            ->latest('id');
    }

    public function getMeterUnitLabelAttribute(): string
    {
        return $this->meter_type === self::METER_HRS ? 'HRS' : 'KM';
    }
}
