<?php

namespace App\Http\Controllers\User;

class AttendanceController extends PortalController
{
    public function __invoke()
    {
        return $this->page('attendance', $this->monthData(12, false));
    }
}
