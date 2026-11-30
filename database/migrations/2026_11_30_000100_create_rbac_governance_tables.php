<?php

use App\Support\Rbac\PermissionRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permission_defaults', function (Blueprint $table): void {
            $table->id();
            $table->string('profile_key', 32);
            $table->string('permission_key', 128);
            $table->string('effect', 8);
            $table->timestamps();

            $table->unique(['profile_key', 'permission_key'], 'role_permission_defaults_unique');
        });

        Schema::create('rbac_delegations', function (Blueprint $table): void {
            $table->id();
            $table->string('grantor_issuer', 255);
            $table->string('grantor_subject', 128);
            $table->string('delegatee_issuer', 255);
            $table->string('delegatee_subject', 128);
            $table->json('target_profile_keys');
            $table->json('target_subjects');
            $table->json('permission_keys');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 128)->nullable();
            $table->string('reason', 255);
            $table->timestamps();

            $table->index(['delegatee_issuer', 'delegatee_subject'], 'rbac_delegations_delegatee_idx');
        });

        Schema::create('permission_overrides', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rbac_delegation_id')->nullable()->constrained('rbac_delegations')->nullOnDelete();
            $table->string('issuer', 255);
            $table->string('external_subject', 128);
            $table->string('role_key', 32);
            $table->string('permission_key', 128);
            $table->string('effect', 8);
            $table->string('granted_by_issuer', 255);
            $table->string('granted_by_subject', 128);
            $table->string('reason', 255);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 128)->nullable();
            $table->timestamps();

            $table->index(
                ['issuer', 'external_subject', 'role_key', 'permission_key'],
                'permission_overrides_scope_idx'
            );
        });

        Schema::create('syllabihub_audit_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_id', 64)->unique();
            $table->string('event_type', 128);
            $table->timestamp('occurred_at');
            $table->string('actor_issuer', 255)->nullable();
            $table->string('actor_subject', 128)->nullable();
            $table->string('actor_role_key', 32)->nullable();
            $table->string('actor_context_id', 64)->nullable();
            $table->string('action', 128);
            $table->string('resource_type', 128)->nullable();
            $table->string('resource_ref', 255)->nullable();
            $table->string('result', 16);
            $table->string('reason_code', 128)->nullable();
            $table->string('correlation_id', 64)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['event_type', 'occurred_at'], 'syllabihub_audit_events_type_time_idx');
        });

        $now = now();
        $rows = [];

        foreach (array_keys(PermissionRegistry::PROFILES) as $profileKey) {
            foreach (PermissionRegistry::all() as $permissionKey => $definition) {
                $rows[] = [
                    'profile_key' => $profileKey,
                    'permission_key' => $permissionKey,
                    'effect' => $definition['defaults'][$profileKey],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('role_permission_defaults')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('syllabihub_audit_events');
        Schema::dropIfExists('permission_overrides');
        Schema::dropIfExists('rbac_delegations');
        Schema::dropIfExists('role_permission_defaults');
    }
};
