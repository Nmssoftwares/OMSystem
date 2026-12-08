<?php

namespace App\Models;

use Database\Factories\AmAssetTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmAssetTransaction extends Model
{
    /** @use HasFactory<AmAssetTransactionFactory> */
    use HasFactory;

    public const Purchase = 'purchase';

    public const Repair = 'repair';

    protected $fillable = [
        'company_id', 'asset_id', 'type', 'quantity', 'vendor_name', 'vendor_contact', 'invoice_number',
        'unit_cost', 'repair_cost', 'opened_on', 'expected_on', 'closed_on', 'warranty_until',
        'notes', 'completion_notes', 'created_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_cost' => 'decimal:2',
        'repair_cost' => 'decimal:2',
        'opened_on' => 'date',
        'expected_on' => 'date',
        'closed_on' => 'date',
        'warranty_until' => 'date',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(AmAsset::class)->withTrashed();
    }
}
