<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AmAsset extends Model
{
    use HasFactory;

    protected $table = 'am_assets';

    public const CONDITION_ACTIVE = 'active';
    public const CONDITION_REPAIR = 'repair';
    public const CONDITION_RETIRED = 'retired';

    public const CONDITION_LABELS = [
        self::CONDITION_ACTIVE  => 'Active / Good',
        self::CONDITION_REPAIR  => 'Under Repair',
        self::CONDITION_RETIRED => 'Retired / Scrap',
    ];

    protected $fillable = [
        'company_id',
        'asset_name',
        'asset_code',
        'category',
        'total_qty',
        'available_qty',
        'purchase_cost',
        'condition_status',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'total_qty'     => 'integer',
        'available_qty' => 'integer',
        'purchase_cost' => 'decimal:2',
        'status'        => 'integer',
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
}
