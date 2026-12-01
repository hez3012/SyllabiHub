<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_packages', function (Blueprint $table): void {
            $table->id();

            // Source identity from FRRS (`courses` row + its program mapping).
            $table->unsignedBigInteger('source_course_id');
            $table->string('course_code', 50);
            $table->string('course_subject', 255)->nullable();
            $table->unsignedBigInteger('source_program_id')->nullable();
            $table->string('program_code', 50)->nullable();
            $table->string('program_title', 255)->nullable();

            // Normalised uniqueness key: program code, or `unresolved` when the
            // FRRS course has no program mapping yet.
            $table->string('program_key', 60);

            // Stored snapshot on the private local disk (DEC-088).
            $table->string('file_name', 255);
            $table->string('file_extension', 10);
            $table->string('stored_path', 512);
            $table->string('checksum_sha256', 64);
            $table->unsignedBigInteger('byte_size');

            // SyllabiHub readiness lifecycle (independent of FRRS status).
            $table->string('readiness_status', 32)->default('retrieved');
            $table->string('blocked_reason', 64)->nullable();

            // Lineage marker: at most one `official` row per (course, program).
            $table->string('official_slot', 20)->nullable();
            $table->timestamp('official_since')->nullable();

            $table->timestamp('source_updated_at')->nullable();
            $table->timestamp('retrieved_at');

            $table->string('retrieved_by_issuer', 255);
            $table->string('retrieved_by_subject', 191);
            $table->string('retrieved_by_role', 20);

            $table->timestamps();

            $table->unique(
                ['course_code', 'program_key', 'official_slot'],
                'template_packages_official_unique'
            );
            $table->index(['course_code', 'program_key'], 'template_packages_pair_idx');
            $table->index('readiness_status', 'template_packages_readiness_idx');
        });

        Schema::create('template_package_transitions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_package_id')
                ->constrained('template_packages')
                ->cascadeOnDelete();

            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);

            $table->string('actor_issuer', 255);
            $table->string('actor_subject', 191);
            $table->string('actor_role', 20);

            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['template_package_id', 'created_at'], 'template_transitions_package_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_package_transitions');
        Schema::dropIfExists('template_packages');
    }
};
