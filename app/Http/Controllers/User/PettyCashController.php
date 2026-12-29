<?php

namespace App\Http\Controllers\User;

class PettyCashController extends PortalController
{
    public function __invoke()
    {
        return $this->page('pettycash', $this->monthData(12));
    }
}
