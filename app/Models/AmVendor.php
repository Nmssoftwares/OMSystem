<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AmVendor extends Model
{
    use SoftDeletes;

    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_REPAIR = 'repair';
    public const TYPE_BOTH = 'both';

    public const TYPE_LABELS = [
        self::TYPE_BOTH => 'Purchase & Repair',
        self::TYPE_PURCHASE => 'Purchase / Supplier',
        self::TYPE_REPAIR => 'Repair Workshop',
    ];

    protected $table = 'am_vendors';

    protected $fillable = [
        'company_id',
        'vendor_name',
        'vendor_code',
        'vendor_type',
        'contact_person',
        'phone',
        'email',
        'address',
        'notes',
        'status',
        'created_by',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 1);
    }

    public function scopeForPurchase(Builder $query): Builder
    {
        return $query->whereIn('vendor_type', [self::TYPE_PURCHASE, self::TYPE_BOTH]);
    }

    public function scopeForRepair(Builder $query): Builder
    {
        return $query->whereIn('vendor_type', [self::TYPE_REPAIR, self::TYPE_BOTH]);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AmAssetTransaction::class, 'vendor_id');
    }
}
