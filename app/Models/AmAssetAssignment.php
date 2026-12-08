<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AmAssetAssignment extends Model
{
    use HasFactory;

    protected $table = 'am_asset_assignments';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_DAMAGED_LOST = 'damaged_lost';

    public const STATUS_TRANSFERRED = 'transferred';

    public const STATUS_VOIDED = 'voided';

    public const STATUS_META = [
        self::STATUS_ISSUED => ['label' => 'Issued', 'badge' => 'primary'],
        self::STATUS_PARTIAL => ['label' => 'Partially Returned', 'badge' => 'info'],
        self::STATUS_RETURNED => ['label' => 'Returned', 'badge' => 'success'],
        self::STATUS_DAMAGED_LOST => ['label' => 'Damaged / Lost', 'badge' => 'danger'],
        self::STATUS_TRANSFERRED => ['label' => 'Transferred', 'badge' => 'secondary'],
        self::STATUS_VOIDED => ['label' => 'Voided', 'badge' => 'secondary'],
    ];

    protected $fillable = [
        'company_id',
        'asset_id',
        'user_id',
        'project_id',
        'issued_qty',
        'returned_qty',
        'damaged_qty',
        'lost_qty',
        'transferred_qty',
        'source_assignment_id',
        'handover_condition',
        'issue_date',
        'expected_return_date',
        'closed_date',
        'status',
        'remarks',
        'issued_by',
    ];

    protected $casts = [
        'issued_qty' => 'integer',
        'returned_qty' => 'integer',
        'damaged_qty' => 'integer',
        'lost_qty' => 'integer',
        'transferred_qty' => 'integer',
        'issue_date' => 'date',
        'expected_return_date' => 'date',
        'closed_date' => 'date',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(AmAsset::class, 'asset_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function sourceAssignment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_assignment_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AmAssetLog::class, 'assignment_id');
    }

    // Units still in worker/mason hand for active assignments
    public function getPendingQtyAttribute(): int
    {
        if (! in_array($this->status, [self::STATUS_ISSUED, self::STATUS_PARTIAL], true)) {
            return 0;
        }

        $accounted = (int) $this->returned_qty
            + (int) $this->damaged_qty
            + (int) $this->lost_qty
            + (int) $this->transferred_qty;

        return max(0, (int) $this->issued_qty - $accounted);
    }
}
