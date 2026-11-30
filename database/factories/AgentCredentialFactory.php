<?php

namespace Database\Factories;

use App\Models\AgentCredential;
use App\Models\Organisation;
use App\Services\AgentGateway\Credentials;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<AgentCredential> */
class AgentCredentialFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['organisation_id' => Organisation::factory(), 'name' => fake()->unique()->words(2, true), 'source' => 'dedicated'];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (AgentCredential $credential): void {
            if ($credential->source === 'dedicated') {
                app(Credentials::class)->store($credential, 'fixture-'.Str::random(32));
            }
        });
    }
}
