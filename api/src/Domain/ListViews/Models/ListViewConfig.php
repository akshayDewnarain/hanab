<?php

namespace Domain\ListViews\Models;

use Domain\Auth\Models\User;
use Domain\ListViews\Database\Factories\ListViewConfigFactory;
use Domain\ListViews\Enums\ListViewConfigScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListViewConfig extends Model
{
    /** @use HasFactory<ListViewConfigFactory> */
    use HasFactory;

    protected $table = 'list_view_configs';

    /** @var list<string> */
    protected $fillable = [
        'entity',
        'name',
        'description',
        'configuration',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'scope' => ListViewConfigScope::class,
            'user_id' => 'integer',
            'configuration' => 'array',
            'is_default' => 'boolean',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ListViewConfig $config): void {
            if ($config->scope === ListViewConfigScope::Global) {
                $config->user_id = null;
                $config->default_for_entity = $config->is_default ? $config->entity : null;
            } else {
                $config->scope = ListViewConfigScope::Personal;
                $config->is_default = false;
                $config->default_for_entity = null;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isGlobal(): bool
    {
        return $this->scope === ListViewConfigScope::Global;
    }

    public function isPersonal(): bool
    {
        return $this->scope === ListViewConfigScope::Personal;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->isPersonal() && $this->user_id === $user->id;
    }

    /**
     * @param  Builder<ListViewConfig>  $query
     * @return Builder<ListViewConfig>
     */
    public function scopeGlobal(Builder $query): Builder
    {
        return $query->where('scope', ListViewConfigScope::Global);
    }

    /**
     * @param  Builder<ListViewConfig>  $query
     * @return Builder<ListViewConfig>
     */
    public function scopePersonal(Builder $query): Builder
    {
        return $query->where('scope', ListViewConfigScope::Personal);
    }

    /**
     * @param  Builder<ListViewConfig>  $query
     * @return Builder<ListViewConfig>
     */
    public function scopeForEntity(Builder $query, string $entity): Builder
    {
        return $query->where('entity', $entity);
    }

    /**
     * @param  Builder<ListViewConfig>  $query
     * @return Builder<ListViewConfig>
     */
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $accessible) use ($user): void {
            $accessible
                ->where(function (Builder $global): void {
                    $global->where('scope', ListViewConfigScope::Global)->whereNull('user_id');
                })
                ->orWhere(function (Builder $personal) use ($user): void {
                    $personal
                        ->where('scope', ListViewConfigScope::Personal)
                        ->where('user_id', $user->id);
                });
        });
    }

    protected static function newFactory(): ListViewConfigFactory
    {
        return ListViewConfigFactory::new();
    }
}
