<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('secret_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('secret_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->longText('ciphertext');
            $table->string('nonce', 64);
            $table->string('algorithm', 64);
            $table->unsignedInteger('key_version');
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['secret_id', 'version']);
            $table->index(['secret_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('secret_versions');
    }
};
