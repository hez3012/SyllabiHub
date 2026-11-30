<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_identities', function (Blueprint $table): void {
            $table->id();
            $table->string('issuer', 255);
            $table->string('subject', 128);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique(['issuer', 'subject'], 'external_identities_issuer_subject_unique');
        });

        Schema::create('auth_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('state_hash', 64)->unique();
            $table->string('nonce_digest', 64)->unique();
            $table->text('code_verifier');
            $table->string('redirect_uri', 2048);
            $table->string('entry', 32)->default('homepage');
            $table->string('session_id_hash', 64)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('nonce_consumed_at')->nullable();
            $table->timestamps();

            $table->index('expires_at');
        });

        Schema::create('auth_contexts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('external_identity_id')
                ->constrained('external_identities')
                ->restrictOnDelete();
            $table->string('role_key', 32);
            $table->string('context_id', 64)->unique();
            $table->string('status', 40)->default('pending_session_persistence');
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 64)->nullable();
            $table->timestamps();

            $table->index(['status', 'role_key'], 'auth_contexts_status_role_idx');
        });

        Schema::create('frrs_revocations', function (Blueprint $table): void {
            $table->id();
            $table->string('event_id', 64)->unique();
            $table->string('context_id', 64);
            $table->string('reason', 64);
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->index('context_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('frrs_revocations');
        Schema::dropIfExists('auth_contexts');
        Schema::dropIfExists('auth_transactions');
        Schema::dropIfExists('external_identities');
    }
};
