<?php

namespace Domain\Insights\Models;

use Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DashboardRun extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'session_id',
        'parent_run_id',
        'origin',
        'prompt',
        'interpreter',
        'interpreter_version',
        'intent',
        'model',
        'prompt_template_version',
        'schema_version',
        'definition_kind',
        'structured_query',
        'visualization_config',
        'status',
        'error_code',
        'error_message',
        'repair_attempted',
        'repair_succeeded',
        'repair_duration_ms',
        'validation_errors',
        'duration_ms',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'schema_version' => 'integer',
        'structured_query' => 'array',
        'visualization_config' => 'array',
        'duration_ms' => 'integer',
        'repair_attempted' => 'boolean',
        'repair_succeeded' => 'boolean',
        'repair_duration_ms' => 'integer',
        'validation_errors' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_run_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_run_id');
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(DashboardRunFeedback::class);
    }

    public function savedDashboards(): HasMany
    {
        return $this->hasMany(SavedDashboard::class);
    }

    public function trace(): HasOne
    {
        return $this->hasOne(DashboardAiTrace::class);
    }
}
