<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VhAssignment extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';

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
        'status',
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
