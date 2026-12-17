<?php

namespace Domain\Insights\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardAiTrace extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'dashboard_run_id',
        'model',
        'request_payload',
        'response_payload',
        'token_usage',
        'duration_ms',
        'expires_at',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'token_usage' => 'array',
        'duration_ms' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(DashboardRun::class, 'dashboard_run_id');
    }
}
