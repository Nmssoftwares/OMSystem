<?php

namespace App\Models;

use Database\Factories\AmAssetTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AmAssetTransaction extends Model
{
    /** @use HasFactory<AmAssetTransactionFactory> */
    use HasFactory;

    protected $table = 'am_asset_transactions';

    public const TYPE_PURCHASE = 1;
    public const TYPE_PURCHASE_RETURN = 2;
    public const TYPE_REPAIR = 3;

    // Backward-compatible aliases (agar purani jagah use ho rahe hon)
    public const Purchase = self::TYPE_PURCHASE;
    public const PurchaseReturn = self::TYPE_PURCHASE_RETURN;
    public const Repair = self::TYPE_REPAIR;

    public const TYPE_LABELS = [
        self::TYPE_PURCHASE => 'Purchase',
        self::TYPE_PURCHASE_RETURN => 'Purchase Return',
        self::TYPE_REPAIR => 'Repair',
    ];

    protected $fillable = [
        'company_id',
        'asset_id',
        'vendor_id',
        'parent_transaction_id',
        'type',
        'quantity',
        'vendor_name',
        'vendor_contact',
        'invoice_number',
        'unit_cost',
        'repair_cost',
        'opened_on',
        'expected_on',
        'closed_on',
        'warranty_until',
        'notes',
        'completion_notes',
        'created_by',
    ];

    protected $casts = [
        'type' => 'integer',
        'quantity' => 'integer',
        'unit_cost' => 'decimal:2',
        'repair_cost' => 'decimal:2',
        'opened_on' => 'date',
        'expected_on' => 'date',
        'closed_on' => 'date',
        'warranty_until' => 'date',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(AmAsset::class, 'asset_id')->withTrashed();
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(AmVendor::class, 'vendor_id')->withTrashed();
    }

    public function parentTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_transaction_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(self::class, 'parent_transaction_id')
            ->where('type', self::TYPE_PURCHASE_RETURN);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AmAssetLog::class, 'asset_transaction_id');
    }
}
