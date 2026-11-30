<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Syllabus domain, template lifecycle, artifacts, handoff, maintenance,
 * configuration and catalogue tables.
 *
 * Additive only. History-bearing relations use `nullOnDelete` or `restrict`
 * so an archive operation can never cascade-delete revisions, artifacts or
 * handoff evidence.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 255);
            $table->string('source_reference', 255);
            $table->string('source_version', 64)->nullable();
            $table->string('mapping_version', 64)->nullable();
            $table->string('status', 32)->default('retrieved');
            $table->text('notes')->nullable();
            $table->json('validation_findings')->nullable();
            $table->string('created_by_issuer', 255)->nullable();
            $table->string('created_by_subject', 128)->nullable();
            $table->timestamp('retrieved_at')->nullable();
            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('retired_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'title'], 'template_packages_status_title_idx');
        });

        Schema::create('workspaces', function (Blueprint $table): void {
            $table->id();
            $table->string('owner_issuer', 255);
            $table->string('owner_subject', 128);
            $table->string('course_code', 32);
            $table->string('course_title', 255);
            $table->string('program', 128)->nullable();
            $table->string('academic_term', 64);
            $table->string('status', 16)->default('active');
            $table->foreignId('template_package_id')->nullable()
                ->constrained('template_packages')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->string('archived_by_subject', 128)->nullable();
            $table->timestamps();

            $table->unique(
                ['owner_issuer', 'owner_subject', 'course_code', 'academic_term'],
                'workspaces_owner_course_term_unique'
            );
            $table->index(['status', 'academic_term'], 'workspaces_status_term_idx');
        });

        Schema::create('syllabus_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->unique()->constrained('workspaces')->restrictOnDelete();
            $table->longText('content_html')->nullable();
            $table->unsignedInteger('current_revision_number')->default(0);
            $table->string('save_state', 16)->default('saved');
            $table->timestamp('last_saved_at')->nullable();
            $table->string('last_saved_by_subject', 128)->nullable();
            $table->timestamps();
        });

        Schema::create('syllabus_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('syllabus_document_id')->constrained('syllabus_documents')->restrictOnDelete();
            $table->unsignedInteger('revision_number');
            $table->longText('content_html');
            $table->string('content_hash', 64);
            $table->foreignId('source_template_package_id')->nullable()
                ->constrained('template_packages')->nullOnDelete();
            $table->string('author_issuer', 255)->nullable();
            $table->string('author_subject', 128)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['syllabus_document_id', 'revision_number'], 'syllabus_revisions_doc_number_unique');
        });

        Schema::create('document_artifacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('syllabus_document_id')->constrained('syllabus_documents')->restrictOnDelete();
            $table->foreignId('syllabus_revision_id')->nullable()
                ->constrained('syllabus_revisions')->nullOnDelete();
            $table->string('format', 8);
            $table->string('source', 16)->default('generated');
            $table->string('status', 16)->default('not_generated');
            $table->string('storage_path', 512)->nullable();
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 128)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->string('created_by_subject', 128)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['syllabus_document_id', 'format', 'status'], 'document_artifacts_doc_format_idx');
        });

        Schema::create('handoff_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('syllabus_document_id')->constrained('syllabus_documents')->restrictOnDelete();
            $table->foreignId('syllabus_revision_id')->constrained('syllabus_revisions')->restrictOnDelete();
            $table->foreignId('document_artifact_id')->nullable()
                ->constrained('document_artifacts')->nullOnDelete();
            $table->string('status', 32);
            $table->string('correlation_id', 64)->unique();
            $table->text('message')->nullable();
            $table->string('receipt_reference', 255)->nullable();
            $table->string('confirmed_by_subject', 128)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->timestamps();

            $table->index(['syllabus_document_id', 'status'], 'handoff_attempts_doc_status_idx');
        });

        Schema::create('maintenance_notices', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 255);
            $table->text('body');
            $table->string('severity', 16)->default('info');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('created_by_subject', 128)->nullable();
            $table->timestamps();

            $table->index(['is_active', 'starts_at'], 'maintenance_notices_active_idx');
        });

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 128)->unique();
            $table->text('value')->nullable();
            $table->string('updated_by_subject', 128)->nullable();
            $table->timestamps();
        });

        Schema::create('catalogue_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('workspaces')->nullOnDelete();
            $table->string('course_code', 32);
            $table->string('course_title', 255);
            $table->string('program', 128)->nullable();
            $table->string('academic_term', 64);
            $table->text('summary')->nullable();
            $table->string('status', 16)->default('draft');
            $table->string('listed_by_subject', 128)->nullable();
            $table->timestamp('listed_at')->nullable();
            $table->timestamps();

            $table->unique(['course_code', 'academic_term', 'program'], 'catalogue_entries_identity_unique');
            $table->index(['status', 'course_code'], 'catalogue_entries_status_course_idx');
        });
    }

    public function down(): void
    {
        // Historical domain data is never dropped automatically.
    }
};
