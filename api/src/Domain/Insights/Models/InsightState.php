<?php

namespace Domain\Insights\Models;

use Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InsightState extends Model
{
    protected $fillable = [
        'user_id',
        'revision',
        'definition',
        'presentation',
        'datasets',
    ];

    protected $casts = [
        'revision' => 'integer',
        'definition' => 'array',
        'presentation' => 'array',
        'datasets' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
