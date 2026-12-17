<?php

namespace Domain\Insights\Models;

use Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedDashboard extends Model
{
    protected $fillable = [
        'user_id',
        'dashboard_run_id',
        'title',
        'description',
        'definition_kind',
        'definition',
    ];

    protected $casts = [
        'definition' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(DashboardRun::class, 'dashboard_run_id');
    }
}
