<?php

namespace App\Services\Finance;

use App\Models\FeeCategory;
use App\Models\FeeSchedule;
use Illuminate\Support\Facades\Auth;

class FeeService
{
    public function createCategory(array $attributes): FeeCategory
    {
        return FeeCategory::create($attributes);
    }

    public function createSchedule(array $attributes): FeeSchedule
    {
        $attributes['created_by'] = $attributes['created_by'] ?? Auth::id();

        return FeeSchedule::create($attributes);
    }
}

