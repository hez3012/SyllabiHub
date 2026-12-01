<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('syllabus_section_presets', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('name', 160);

            // A preset may target a specific course and program, or be global.
            $table->string('course_code', 50)->nullable();
            $table->string('program_key', 60)->nullable();

            $table->json('structure');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_default')->default(false);

            $table->timestamps();

            $table->index(['course_code', 'program_key'], 'syllabus_presets_target_idx');
        });

        Schema::create('syllabus_workspaces', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);

            $table->string('course_code', 50)->nullable();
            $table->string('program_key', 60)->nullable();

            $table->string('status', 24)->default('draft');

            $table->foreignId('preset_id')
                ->nullable()
                ->constrained('syllabus_section_presets')
                ->nullOnDelete();

            $table->unsignedBigInteger('current_revision_id')->nullable();

            $table->string('owner_issuer', 255);
            $table->string('owner_subject', 191);
            $table->string('owner_role', 20);

            $table->timestamp('last_saved_at')->nullable();
            $table->timestamps();

            $table->index(['owner_issuer', 'owner_subject'], 'syllabus_workspaces_owner_idx');
            $table->index('status', 'syllabus_workspaces_status_idx');
        });

        Schema::create('syllabus_workspace_revisions', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('workspace_id')
                ->constrained('syllabus_workspaces')
                ->cascadeOnDelete();

            $table->unsignedInteger('revision_no');
            $table->longText('content');
            $table->string('checksum_sha256', 64);
            $table->string('note', 255)->nullable();

            $table->string('created_by_issuer', 255);
            $table->string('created_by_subject', 191);
            $table->string('created_by_role', 20);

            $table->timestamps();

            $table->unique(['workspace_id', 'revision_no'], 'syllabus_revisions_number_unique');
            $table->index('checksum_sha256', 'syllabus_revisions_checksum_idx');
        });

        Schema::create('syllabus_pushes', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('workspace_id')
                ->constrained('syllabus_workspaces')
                ->cascadeOnDelete();

            $table->foreignId('revision_id')
                ->constrained('syllabus_workspace_revisions')
                ->cascadeOnDelete();

            $table->string('course_code', 50);
            $table->string('program_key', 60)->nullable();
            $table->unsignedBigInteger('frrs_program_id')->nullable();

            $table->string('status', 16)->default('pending');
            $table->unsignedBigInteger('frrs_syllabus_id')->nullable();
            $table->json('response')->nullable();
            $table->text('error')->nullable();

            $table->string('actor_issuer', 255);
            $table->string('actor_subject', 191);
            $table->string('actor_role', 20);

            $table->timestamps();

            $table->index(['workspace_id', 'created_at'], 'syllabus_pushes_workspace_idx');
            $table->index('status', 'syllabus_pushes_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('syllabus_pushes');
        Schema::dropIfExists('syllabus_workspace_revisions');
        Schema::dropIfExists('syllabus_workspaces');
        Schema::dropIfExists('syllabus_section_presets');
    }
};
