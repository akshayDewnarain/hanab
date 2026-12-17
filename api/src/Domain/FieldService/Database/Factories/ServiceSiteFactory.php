<?php

namespace Domain\FieldService\Database\Factories;

use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\ServiceSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceSite> */
class ServiceSiteFactory extends Factory
{
    /** {@inheritdoc} */
    protected $model = ServiceSite::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'name' => $this->faker->streetName(),
            'street' => $this->faker->streetAddress(),
            'postal_code' => $this->faker->postcode(),
            'city' => $this->faker->city(),
            'country' => 'NL',
            'instructions' => $this->faker->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
