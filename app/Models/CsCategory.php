<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CsCategory extends Model
{
    protected $fillable = ['company_id', 'name', 'status', 'sorting'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
