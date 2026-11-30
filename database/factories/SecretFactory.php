<?php

namespace Database\Factories;

use App\Models\Environment;
use App\Models\Secret;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Secret> */
class SecretFactory extends Factory
{
    public function definition(): array
    {
        return ['environment_id' => Environment::factory(), 'key' => fake()->unique()->lexify('SECRET_????'), 'current_version' => 1];
    }
}
