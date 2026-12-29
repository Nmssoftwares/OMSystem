<?php

namespace App\Http\Controllers\API\User\Pc;

use App\Http\Controllers\API\User\MobileController;

class PettyCashController extends MobileController
{
    public function __invoke()
    {
        $d = $this->monthly();

        return [
            'month' => $d['month']->format('Y-m'),
            'total' => round($d['cash']->sum('amount'), 2),
            'total_advance' => $d['upaad'],
            'entries' => $d['cash']->map(fn ($r) => [
                'date' => $r->transaction_date,
                'amount' => (float) $r->amount,
                'notes' => $r->notes,
                'type' => $r->type_name,
                'is_advance' => (bool) $r->is_deduct_from_salary,
            ]),
        ];
    }
}
