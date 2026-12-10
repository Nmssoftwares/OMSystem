<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectPayment extends Model
{
    protected $table = 'project_payments';

    protected $fillable = [
        'company_id',
        'project_id',
        'company_account_id',
        'received_by',
        'receipt_no',
        'payment_date',
        'amount',
        'payment_mode',
        'reference_no',
        'payment_type',
        'remarks',
    ];

    protected $casts = [
        'payment_date' => 'date:Y-m-d',
        'amount'       => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function companyAccount(): BelongsTo
    {
        return $this->belongsTo(BaCompanyAccount::class, 'company_account_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
