<?php

namespace App\Http\Controllers\User;

class DashboardController extends PortalController
{
    public function __invoke()
    {
        return $this->page('dashboard', $this->monthData(12));
    }
}
