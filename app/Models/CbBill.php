<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbBill extends Model
{
    protected $fillable = [
        'company_id', 'project_id', 'letterpad_id', 'bill_no', 'bill_date',
        'to_name', 'to_address', 'status', 'quotation_id', 'quotation_sr_no',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class)->where('quotations.company_id', auth()->user()->company_id);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function letterpad(): BelongsTo
    {
        return $this->belongsTo(CbLetterpad::class, 'letterpad_id');
    }
}
