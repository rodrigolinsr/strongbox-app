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
        Schema::table('secrets', function (Blueprint $table) {
            $table->text('description')->nullable()->after('key');
            $table->foreignUlid('created_by')->nullable()->after('current_version')->constrained('users')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });

        Schema::table('secret_versions', function (Blueprint $table) {
            $table->string('actor_type')->nullable()->after('created_by');
            $table->ulid('actor_id')->nullable()->after('actor_type');
            $table->text('change_note')->nullable()->after('actor_id');
            $table->index(['actor_type', 'actor_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('secret_versions', function (Blueprint $table) {
            $table->dropIndex(['actor_type', 'actor_id']);
            $table->dropColumn(['actor_type', 'actor_id', 'change_note']);
        });

        Schema::table('secrets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn('description');
        });
    }
};
