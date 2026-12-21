<?php

namespace App\Http\Controllers\Cs;

use App\Models\CsUnit;

class UnitController extends SettingController
{
    protected string $model = CsUnit::class;
    protected string $resource = 'units';
    protected int $nameLimit = 100;
    protected array $extraRules = ['short_name' => ['nullable', 'string', 'max:20']];
}
