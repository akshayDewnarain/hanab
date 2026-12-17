<?php

namespace Domain\FieldService\Database\Factories;

use Domain\FieldService\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    /** {@inheritdoc} */
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'reference' => $this->faker->optional()->bothify('KL-####'),
            'email' => $this->faker->optional()->companyEmail(),
            'phone' => $this->faker->optional()->phoneNumber(),
            'is_active' => true,
        ];
    }
}
