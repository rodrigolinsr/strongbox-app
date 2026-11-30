<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\AgentService;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class AgentGatewaySeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('email', 'test@example.com')->firstOrFail();
        $organisation = Organisation::query()->firstOrCreate(['slug' => 'agent-gateway-demo'], [
            'name' => 'Agents Demo',
            'created_by' => $owner->id,
        ]);
        $organisation->members()->syncWithoutDetaching([$owner->id => ['role' => OrganisationMember::RoleOwner]]);

        if (! $organisation->agents()->where('name', 'Demo agent')->exists()) {
            Agent::factory()->create(['organisation_id' => $organisation->id, 'name' => 'Demo agent', 'disabled_at' => now()]);
        }

        if (! $organisation->agentServices()->where('slug', 'demo-api')->exists()) {
            AgentService::factory()->create(['organisation_id' => $organisation->id, 'slug' => 'demo-api', 'name' => 'Demo API']);
        }
    }
}
