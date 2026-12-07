<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    public const ATTENDANCE_DESCRIPTION = 'Track daily attendance, wage rates, and site attendance records.';

    protected $fillable = [
        'name',
        'short_name',
        'description',
        'icon',
        'dashboard_url',
        'status',
    ];

    public function getDescriptionAttribute(?string $description): ?string
    {
        return $description === 'Track daily labour attendance, daily wage rates, and site hazri records.'
            ? self::ATTENDANCE_DESCRIPTION
            : $description;
    }

    public function assignModules()
    {
        return $this->hasMany(AssignModule::class, 'module_id');
    }
}
