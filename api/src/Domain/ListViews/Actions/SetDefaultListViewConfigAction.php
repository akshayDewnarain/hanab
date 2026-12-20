<?php

namespace Domain\ListViews\Actions;

use Domain\ListViews\Enums\ListViewConfigScope;
use Domain\ListViews\Models\ListViewConfig;
use Domain\Support\Actions\BaseAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetDefaultListViewConfigAction extends BaseAction
{
    public function execute(ListViewConfig $config): ListViewConfig
    {
        if ($config->scope !== ListViewConfigScope::Global) {
            throw ValidationException::withMessages([
                'scope' => 'Only a global configuration can be the entity default.',
            ]);
        }

        return DB::transaction(function () use ($config): ListViewConfig {
            ListViewConfig::query()
                ->forEntity($config->entity)
                ->global()
                ->lockForUpdate()
                ->get();

            ListViewConfig::query()
                ->forEntity($config->entity)
                ->global()
                ->where('id', '!=', $config->id)
                ->update([
                    'is_default' => false,
                    'default_for_entity' => null,
                ]);

            $config->is_default = true;
            $config->default_for_entity = $config->entity;
            $config->save();

            return $config->refresh();
        });
    }
}
