<?php

namespace Database\Factories;

use App\Models\Agent;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Agent> */
class AgentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['organisation_id' => Organisation::factory(), 'name' => fake()->unique()->words(2, true)];
    }
}
