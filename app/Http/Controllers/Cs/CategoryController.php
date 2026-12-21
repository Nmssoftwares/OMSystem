<?php

namespace App\Http\Controllers\Cs;

use App\Models\CsCategory;

class CategoryController extends SettingController
{
    protected string $model = CsCategory::class;
    protected string $resource = 'categories';
    protected int $nameLimit = 150;
}
