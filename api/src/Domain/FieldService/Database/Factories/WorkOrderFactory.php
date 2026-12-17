<?php

namespace Domain\FieldService\Database\Factories;

use Domain\FieldService\Enums\WorkOrderPriority;
use Domain\FieldService\Enums\WorkOrderSource;
use Domain\FieldService\Enums\WorkOrderStatus;
use Domain\FieldService\Enums\WorkOrderType;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderNumber;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkOrder> */
class WorkOrderFactory extends Factory
{
    /** {@inheritdoc} */
    protected $model = WorkOrder::class;

    public function definition(): array
    {
        $site = ServiceSite::factory()->create();

        return [
            'number' => WorkOrderNumber::next(),
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->optional()->paragraph(),
            'customer_id' => $site->customer_id,
            'service_site_id' => $site->id,
            'type' => WorkOrderType::Maintenance,
            'priority' => WorkOrderPriority::Normal,
            'status' => WorkOrderStatus::Draft,
            'source' => WorkOrderSource::Internal,
            'customer_name' => $site->customer?->name,
            'site_name' => $site->name,
            'site_street' => $site->street,
            'site_postal_code' => $site->postal_code,
            'site_city' => $site->city,
            'site_country' => $site->country,
        ];
    }
}
