<?php

namespace App\Http\Controllers\API\User\At;

use App\Http\Controllers\API\User\MobileController;

class AttendanceController extends MobileController
{
    public function __invoke()
    {
        $d = $this->monthly(false);

        return [
            'month' => $d['month']->format('Y-m'),
            'summary' => $d['summary'],
            'records' => $d['days']->sortKeys()->values()->map(fn ($r) => [
                'date' => $r->attendance_date->toDateString(),
                'code' => ['A', 'P', 'HD', '1.5D', '2.0D', '2.5D'][$r->attendance_code],
                'units' => (float) $r->day_units,
            ]),
        ];
    }
}
