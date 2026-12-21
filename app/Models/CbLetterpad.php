<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbLetterpad extends Model
{
    protected $fillable = [
        'company_id', 'name', 'title', 'address', 'logo_path',
        'mobile_primary', 'mobile_secondary', 'pan_no', 'status',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
