<?php

namespace Domain\Insights\Models;

use Illuminate\Database\Eloquent\Model;

class DashboardRunDailyStat extends Model
{
    protected $fillable = [
        'day',
        'status',
        'interpreter_version',
        'prompt_template_version',
        'model',
        'total',
        'repair_attempted',
        'repair_succeeded',
    ];

    protected $casts = [
        'day' => 'date',
        'total' => 'integer',
        'repair_attempted' => 'integer',
        'repair_succeeded' => 'integer',
    ];
}
