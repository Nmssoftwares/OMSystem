<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VhAssignment extends Model
{
    protected $table = 'vh_assignments';

    protected $fillable = [
        'company_id',
        'vehicle_id',
        'project_id',
        'driver_id',
        'assigned_from',
        'assigned_to',
        'start_meter',
        'end_meter',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'assigned_from' => 'date',
        'assigned_to'   => 'date',
        'start_meter'   => 'decimal:2',
        'end_meter'     => 'decimal:2',
    ];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeActiveAllocation(Builder $query): Builder
    {
        return $query->whereNull('assigned_to');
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

    public function getMeterDeltaAttribute(): ?float
    {
        if ($this->start_meter === null || $this->end_meter === null) {
            return null;
        }

        return round((float) $this->end_meter - (float) $this->start_meter, 2);
    }
}
