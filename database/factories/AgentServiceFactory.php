<?php

namespace Database\Factories;

use App\Models\AgentCredential;
use App\Models\AgentService;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<AgentService> */
class AgentServiceFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'organisation_id' => Organisation::factory(),
            'agent_credential_id' => fn (array $attributes): string => AgentCredential::factory()->create(['organisation_id' => $attributes['organisation_id']])->id,
            'name' => fake()->words(2, true),
            'slug' => 'service-'.Str::lower(Str::random(10)),
            'origin' => 'https://api.example.com',
            'auth_type' => 'bearer',
            'request_headers' => [],
            'rules' => [['method' => 'GET', 'path' => '/v1/models']],
        ];
    }
}
