<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        return [
            'service_id'      => Service::factory(),
            'full_name'       => fake()->firstName() . ' ' . fake()->lastName(),
            'phone'           => '+2567' . fake()->numerify('########'),
            'location'        => 'Kampala',
            'preferred_date'  => now()->addDays(2)->format('Y-m-d'),
            'project_details' => fake()->sentence(),
            'is_active'       => true,
        ];
    }
}