<?php

namespace Domain\ListViews\Database\Factories;

use Domain\Auth\Models\User;
use Domain\ListViews\Enums\ListViewConfigScope;
use Domain\ListViews\Models\ListViewConfig;
use Domain\ListViews\Support\ListViewConfigSchema;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ListViewConfig> */
class ListViewConfigFactory extends Factory
{
    protected $model = ListViewConfig::class;

    public function definition(): array
    {
        return [
            'entity' => 'customers',
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'configuration' => $this->configuration(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (ListViewConfig $config): void {
            $config->scope ??= ListViewConfigScope::Personal;
            $config->is_default ??= false;
            if ($config->scope === ListViewConfigScope::Personal && $config->user_id === null) {
                $config->user_id = User::factory()->create()->id;
            }
            if ($config->scope === ListViewConfigScope::Global) {
                $config->user_id = null;
            }
        });
    }

    public function global(): static
    {
        return $this->afterMaking(function (ListViewConfig $config): void {
            $config->scope = ListViewConfigScope::Global;
            $config->user_id = null;
        });
    }

    public function personal(?User $user = null): static
    {
        return $this->afterMaking(function (ListViewConfig $config) use ($user): void {
            $config->scope = ListViewConfigScope::Personal;
            $config->user_id = $user?->id ?? User::factory()->create()->id;
            $config->is_default = false;
        });
    }

    public function default(): static
    {
        return $this->global()->afterMaking(function (ListViewConfig $config): void {
            $config->is_default = true;
        });
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function configuration(array $overrides = []): array
    {
        return array_replace([
            'version' => ListViewConfigSchema::VERSION,
            'columns' => [
                ['name' => 'name', 'visible' => true, 'width' => null, 'quickFilter' => true],
                ['name' => 'reference', 'visible' => true, 'width' => 180, 'quickFilter' => false],
            ],
            'quickFilterOrder' => ['name'],
            'filters' => ['is_active' => true],
            'sort' => 'name',
            'perPage' => 25,
        ], $overrides);
    }
}
