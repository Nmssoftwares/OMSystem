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

    protected $fillable = [
        'company_id',
        'asset_id',
        'assignment_id',
        'user_id',
        'project_id',
        'action_type',
        'qty',
        'condition_note',
        'performed_by',
    ];

    protected $casts = [
        'qty' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(AmAsset::class, 'asset_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(AmAssetAssignment::class, 'assignment_id');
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
