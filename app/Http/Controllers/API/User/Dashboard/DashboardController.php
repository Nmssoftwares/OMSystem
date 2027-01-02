<?php

namespace App\Http\Controllers\API\User\Dashboard;

use App\Http\Controllers\API\User\MobileController;

class DashboardController extends MobileController
{
    public function __invoke()
    {
        $d = $this->monthly();
        $flags = $this->moduleFlags(request()->user());

        return [
            'month' => $d['month']->format('Y-m'),
            'total_sallary' => $d['salary'],
            'total_advance' => $d['upaad'],
            'remaining_sallary' => $d['remainingSalary'],
            'extra_advance_taken' => $d['extraAdvance'],
            'advance_percent' => round($d['percent'], 1),
            'attendance_summary' => $d['summary'] + [
                'total_days' => $d['units'],
            ],
            'has_records' => $d['days']->isNotEmpty() || $d['cash']->isNotEmpty(),
        ] + $flags;
    }
}