<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organisation_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamp('disabled_at')->nullable();
            $table->timestamps();
            $table->unique(['organisation_id', 'name']);
        });

        Schema::create('agent_credentials', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organisation_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('source', 16);
            $table->foreignUlid('secret_id')->nullable()->constrained()->nullOnDelete();
            $table->text('ciphertext')->nullable();
            $table->string('nonce')->nullable();
            $table->string('algorithm')->nullable();
            $table->unsignedInteger('key_version')->nullable();
            $table->timestamps();
            $table->unique(['organisation_id', 'name']);
        });

        Schema::create('agent_services', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('agent_credential_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('slug', 64);
            $table->string('origin');
            $table->string('auth_type', 16);
            $table->string('auth_header', 64)->nullable();
            $table->json('request_headers');
            $table->json('rules');
            $table->timestamps();
            $table->unique(['organisation_id', 'slug']);
        });

        Schema::create('agent_service_grants', function (Blueprint $table): void {
            $table->foreignUlid('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('agent_service_id')->constrained()->cascadeOnDelete();
            $table->primary(['agent_id', 'agent_service_id']);
        });

        Schema::create('agent_tokens', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('agent_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('token_prefix', 20);
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('agent_request_logs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organisation_id')->constrained()->cascadeOnDelete();
            $table->ulid('agent_id');
            $table->ulid('agent_service_id')->nullable();
            $table->string('agent_name', 100);
            $table->string('service_name', 100)->nullable();
            $table->string('method', 12);
            $table->string('matched_rule', 255)->nullable();
            $table->string('outcome', 32);
            $table->unsignedSmallInteger('status')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamp('created_at');
            $table->index(['organisation_id', 'id']);
            $table->index(['organisation_id', 'agent_id', 'id']);
            $table->index(['organisation_id', 'agent_service_id', 'id'], 'agent_log_org_service_index');
            $table->index(['organisation_id', 'outcome', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_request_logs');
        Schema::dropIfExists('agent_tokens');
        Schema::dropIfExists('agent_service_grants');
        Schema::dropIfExists('agent_services');
        Schema::dropIfExists('agent_credentials');
        Schema::dropIfExists('agents');
    }
};
