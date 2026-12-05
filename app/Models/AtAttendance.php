<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtAttendance extends Model
{
    protected $table = 'at_attendances';

    public const CODE_ABSENT       = 0;
    public const CODE_PRESENT      = 1;
    public const CODE_HALF_DAY     = 2;
    public const CODE_ONE_HALF_DAY = 3;
    public const CODE_DOUBLE_DAY   = 4;
    public const CODE_TWO_HALF_DAY = 5;

    public const STATUS_META = [
        self::CODE_ABSENT => [
            'label' => 'Absent',
            'short' => 'A',
            'units' => 0.0,
            'badge' => 'danger',
        ],
        self::CODE_PRESENT => [
            'label' => 'Present (Full Day)',
            'short' => 'P',
            'units' => 1.0,
            'badge' => 'success',
        ],
        self::CODE_HALF_DAY => [
            'label' => 'Half Day',
            'short' => 'HD',
            'units' => 0.5,
            'badge' => 'warning',
        ],
        self::CODE_ONE_HALF_DAY => [
            'label' => '1.5 Day (Overtime)',
            'short' => '1.5D',
            'units' => 1.5,
            'badge' => 'info',
        ],
        self::CODE_DOUBLE_DAY => [
            'label' => '2.0 Day (Night OT)',
            'short' => '2.0D',
            'units' => 2.0,
            'badge' => 'primary',
        ],
        self::CODE_TWO_HALF_DAY => [
            'label' => '2.5 Day (Extended OT)',
            'short' => '2.5D',
            'units' => 2.5,
            'badge' => 'dark',
        ],
    ];

    protected $fillable = [
        'company_id',
        'user_id',
        'project_id',
        'attendance_date',
        'attendance_code',
        'day_units',
        'remarks',
        'marked_by',
    ];

    protected $casts = [
        'attendance_date' => 'date:Y-m-d',
        'attendance_code' => 'integer',
        'day_units'       => 'decimal:1',
    ];

    public static function unitsForCode(int $code): float
    {
        return self::STATUS_META[$code]['units'] ?? 0.0;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
