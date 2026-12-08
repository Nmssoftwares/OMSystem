<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AmAsset extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'am_assets';

    public const CONDITION_ACTIVE = 'active';

    public const CONDITION_REPAIR = 'repair';

    public const CONDITION_RETIRED = 'retired';

    public const CONDITION_LABELS = [
        self::CONDITION_ACTIVE => 'Good',
        self::CONDITION_REPAIR => 'Damaged / Repair',
        self::CONDITION_RETIRED => 'Scrapped',
    ];

    protected $fillable = [
        'company_id',
        'asset_name',
        'asset_code',
        'serial_number',
        'category',
        'total_qty',
        'available_qty',
        'needs_repair_qty',
        'damaged_qty',
        'in_repair_qty',
        'scrapped_qty',
        'purchase_cost',
        'condition_status',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'total_qty' => 'integer',
        'available_qty' => 'integer',
        'needs_repair_qty' => 'integer',
        'damaged_qty' => 'integer',
        'in_repair_qty' => 'integer',
        'scrapped_qty' => 'integer',
        'purchase_cost' => 'decimal:2',
        'status' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AmAssetAssignment::class, 'asset_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AmAssetLog::class, 'asset_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AmAssetTransaction::class, 'asset_id');
    }

    // Total units currently out with workers/masons (excluding store stock and non-available buckets)
    public function getIssuedQtyAttribute(): int
    {
        $unavailable = (int) $this->needs_repair_qty + (int) $this->damaged_qty + (int) $this->in_repair_qty;

        return max(0, (int) $this->total_qty - (int) $this->available_qty - $unavailable);
    }

    public function updateConditionFromStock(): void
    {
        $hasRepairOrDamage = ((int) $this->needs_repair_qty + (int) $this->damaged_qty + (int) $this->in_repair_qty) > 0;

        if ((int) $this->total_qty === 0 && (int) $this->scrapped_qty > 0) {
            $this->condition_status = self::CONDITION_RETIRED;
        } elseif ($hasRepairOrDamage) {
            $this->condition_status = self::CONDITION_REPAIR;
        } else {
            $this->condition_status = self::CONDITION_ACTIVE;
        }
    }
}
