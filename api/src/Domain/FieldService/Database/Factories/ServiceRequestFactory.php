<?php

namespace Domain\FieldService\Database\Factories;

use Domain\FieldService\Enums\ServiceRequestChannel;
use Domain\FieldService\Enums\ServiceRequestStatus;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Support\ServiceRequestNumber;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceRequest> */
class ServiceRequestFactory extends Factory
{
    /** {@inheritdoc} */
    protected $model = ServiceRequest::class;

    public function definition(): array
    {
        return [
            'reference' => ServiceRequestNumber::next(),
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'customer_id' => Customer::factory(),
            'service_site_id' => null,
            'reporter_name' => $this->faker->name(),
            'reporter_email' => $this->faker->optional()->safeEmail(),
            'reporter_phone' => $this->faker->optional()->phoneNumber(),
            'channel' => ServiceRequestChannel::Phone,
            'received_at' => now(),
            'status' => ServiceRequestStatus::New,
            'internal_notes' => null,
            'resolution' => null,
            'handled_at' => null,
            'created_by' => null,
        ];
    }
}
