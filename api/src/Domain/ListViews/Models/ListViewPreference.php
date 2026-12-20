<?php

namespace Domain\ListViews\Models;

use Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListViewPreference extends Model
{
    protected $table = 'list_view_preferences';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'entity',
        'list_view_config_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'list_view_config_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function configuration(): BelongsTo
    {
        return $this->belongsTo(ListViewConfig::class, 'list_view_config_id');
    }
}
