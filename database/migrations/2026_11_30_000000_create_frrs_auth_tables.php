<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SyllabiHub-side storage for the approved FRRS authentication handoff.
 *
 * Specification: 09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md
 * (section 6.3, revision 8). No FRRS session reference is stored here: FRRS
 * owns the session reference and SyllabiHub only stores its own context id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_identities', function (Blueprint $table) {
            $table->id();
            $table->string('issuer', 255);
            $table->string('subject', 255);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();

            $table->unique(['issuer', 'subject']);
        });

        Schema::create('auth_transactions', function (Blueprint $table) {
            $table->id();
            $table->char('state_hash', 64)->unique();
            $table->char('nonce_digest', 64)->unique();
            // Encrypted by the model's `encrypted` cast; never logged.
            $table->text('code_verifier');
            $table->string('redirect_uri', 2048);
            $table->string('entry', 32);
            // Hash of SyllabiHub's own session id, used only for browser binding.
            $table->char('session_id_hash', 64);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('nonce_consumed_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('session_id_hash');
            $table->index('expires_at');
        });

        Schema::create('auth_contexts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('external_identity_id')
                ->constrained('external_identities')
                ->cascadeOnDelete();
            $table->string('role_key', 32);
            $table->string('context_id', 64)->unique();
            // pending_session_persistence | active | revoked (D-49).
            $table->string('status', 64)->default('pending_session_persistence');
            $table->timestamp('issued_at');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 64)->nullable();

            $table->index(['status', 'role_key']);
        });

        Schema::create('frrs_revocations', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 64)->unique();
            $table->string('context_id', 64);
            $table->string('reason', 64);
            $table->timestamp('received_at');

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
