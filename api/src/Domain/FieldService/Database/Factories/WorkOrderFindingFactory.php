<?php

namespace Domain\FieldService\Database\Factories;

use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Models\WorkOrderFinding;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkOrderFinding> */
class WorkOrderFindingFactory extends Factory
{
    /** {@inheritdoc} */
    protected $model = WorkOrderFinding::class;

    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'service_visit_id' => null,
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->optional()->paragraph(),
            'created_by' => null,
        ];
    }
}
