<?php

namespace Domain\Insights\Models;

use Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardRunFeedback extends Model
{
    protected $table = 'dashboard_run_feedback';

    protected $fillable = [
        'dashboard_run_id',
        'user_id',
        'positive',
        'reason',
        'comment',
    ];

    protected $casts = [
        'positive' => 'boolean',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(DashboardRun::class, 'dashboard_run_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
