<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Project extends Model
{
    protected $fillable = [
        'company_id',
        'project_type_id',
        'site_incharge_id',
        'project_name',
        'project_label',
        'owner_name',
        'owner_label',
        'contract_value',
        'project_address',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'contract_value' => 'decimal:2',
        'start_date'     => 'date:Y-m-d',
        'end_date'       => 'date:Y-m-d',
        'status'         => 'integer',
    ];

    public function projectType(): BelongsTo
    {
        return $this->belongsTo(ProjectType::class, 'project_type_id');
    }

    public function siteIncharge(): BelongsTo
    {
        return $this->belongsTo(User::class, 'site_incharge_id');
    }
}
