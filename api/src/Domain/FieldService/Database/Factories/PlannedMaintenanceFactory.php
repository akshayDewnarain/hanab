<?php

namespace Domain\FieldService\Database\Factories;

use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\FieldService\Models\ServiceSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PlannedMaintenance> */
class PlannedMaintenanceFactory extends Factory
{
    /** {@inheritdoc} */
    protected $model = PlannedMaintenance::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'service_site_id' => fn (array $attributes): int => ServiceSite::factory()->create([
                'customer_id' => $attributes['customer_id'],
            ])->id,
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->optional()->paragraph(),
            'planned_date' => now()->addWeek()->toDateString(),
            'notes' => null,
            'created_by' => null,
        ];
    }
}
