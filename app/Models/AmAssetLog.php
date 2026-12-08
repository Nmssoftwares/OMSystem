<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmAssetLog extends Model
{
    use HasFactory;

    protected $table = 'am_asset_logs';

    public const ACTION_STOCK_IN = 'stock_in';

    public const ACTION_ISSUE = 'issue';

    public const ACTION_RETURN = 'return';

    public const ACTION_DAMAGE = 'damage';

    public const ACTION_LOSS = 'loss';

    public const ACTION_TRANSFER = 'transfer';

    public const ACTION_NEEDS_REPAIR = 'needs_repair';

    public const ACTION_REPAIR_SENT = 'repair_sent';

    public const ACTION_REPAIR_COMPLETED = 'repair_completed';

    public const ACTION_SCRAP = 'scrap';

    public const ACTION_VOID = 'void';

    public const ACTION_ARCHIVE = 'archive';

    public const ACTION_STOCK_ADJUSTMENT = 'stock_adjustment';

    public const ACTION_LABELS = [
        self::ACTION_STOCK_IN => 'Stock In',
        self::ACTION_ISSUE => 'Issue',
        self::ACTION_RETURN => 'Return',
        self::ACTION_DAMAGE => 'Damage',
        self::ACTION_LOSS => 'Loss',
        self::ACTION_TRANSFER => 'Transfer',
        self::ACTION_NEEDS_REPAIR => 'Needs Repair',
        self::ACTION_REPAIR_SENT => 'Sent for Repair',
        self::ACTION_REPAIR_COMPLETED => 'Repair Completed',
        self::ACTION_SCRAP => 'Scrap',
        self::ACTION_VOID => 'Assignment Voided',
        self::ACTION_ARCHIVE => 'Asset Archived',
        self::ACTION_STOCK_ADJUSTMENT => 'Stock Adjustment',
    ];

    protected $fillable = [
        'company_id',
        'asset_id',
        'assignment_id',
        'user_id',
        'project_id',
        'asset_transaction_id',
        'action_type',
        'qty',
        'occurred_on',
        'condition_note',
        'performed_by',
    ];

    protected $casts = [
        'qty' => 'integer',
        'occurred_on' => 'date',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(AmAsset::class, 'asset_id')->withTrashed();
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(AmAssetAssignment::class, 'assignment_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(AmAssetTransaction::class, 'asset_transaction_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
