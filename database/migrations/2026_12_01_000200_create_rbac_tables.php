<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permission_defaults', function (Blueprint $table): void {
            $table->id();
            $table->string('profile_key', 32);
            $table->string('permission_key', 96);
            $table->string('effect', 8)->default('deny');
            $table->timestamps();

            $table->unique(['profile_key', 'permission_key'], 'role_defaults_profile_key_unique');
        });

        Schema::create('rbac_delegations', function (Blueprint $table): void {
            $table->id();
            $table->string('grantor_issuer', 255);
            $table->string('grantor_subject', 128);
            $table->string('delegated_issuer', 255);
            $table->string('delegated_subject', 128);
            $table->string('delegated_role_key', 32);
            $table->json('target_profiles');
            $table->json('permission_keys');
            $table->json('modules');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 96)->nullable();
            $table->timestamps();

            $table->index(['delegated_issuer', 'delegated_subject', 'delegated_role_key'], 'delegations_target_idx');
            $table->index('revoked_at');
        });

        Schema::create('permission_overrides', function (Blueprint $table): void {
            $table->id();
            $table->string('issuer', 255);
            $table->string('subject', 128);
            $table->string('role_key', 32);
            $table->string('permission_key', 96);
            $table->string('effect', 8);
            $table->string('grantor_issuer', 255)->nullable();
            $table->string('grantor_subject', 128)->nullable();
            $table->string('grantor_role_key', 32)->nullable();
            $table->foreignId('delegation_id')->nullable()->constrained('rbac_delegations')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 96)->nullable();
            $table->timestamps();

            $table->index(['issuer', 'subject', 'role_key', 'permission_key'], 'overrides_identity_key_idx');
            $table->index('revoked_at');
        });

        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_key', 96);
            $table->string('actor_issuer', 255)->nullable();
            $table->string('actor_subject', 128)->nullable();
            $table->string('actor_role_key', 32)->nullable();
            $table->string('action', 128);
            $table->string('resource_type', 96)->nullable();
            $table->string('resource_ref', 255)->nullable();
            $table->string('result', 16)->default('success');
            $table->string('reason_code', 96)->nullable();
            $table->string('correlation_id', 64)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['event_key', 'created_at'], 'audit_events_key_time_idx');
            $table->index(['actor_subject', 'created_at'], 'audit_events_actor_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('permission_overrides');
        Schema::dropIfExists('rbac_delegations');
        Schema::dropIfExists('role_permission_defaults');
    }
};
