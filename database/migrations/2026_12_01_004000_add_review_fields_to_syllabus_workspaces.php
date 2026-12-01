<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Director review and publication (DEC-165).
 *
 * `official_slot` marks the one official syllabus per course and program, the
 * same way `template_packages` marks the official template. `published_at`
 * records that a version reached the public catalogue, so a later version can
 * take the official slot while the older one stays publicly visible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            $table->string('official_slot', 32)->nullable()->after('status');
            $table->timestamp('published_at')->nullable()->after('official_slot');
            $table->timestamp('withdrawn_at')->nullable()->after('published_at');
            $table->timestamp('reviewed_at')->nullable()->after('withdrawn_at');
            $table->string('reviewed_by_subject', 64)->nullable()->after('reviewed_at');
            $table->text('review_note')->nullable()->after('reviewed_by_subject');

            // Only one official version per course and program. MySQL treats
            // NULLs as distinct, so non-official rows never collide.
            $table->unique(
                ['course_code', 'program_key', 'official_slot'],
                'syllabus_workspaces_official_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            $table->dropUnique('syllabus_workspaces_official_unique');
            $table->dropColumn([
                'official_slot',
                'published_at',
                'withdrawn_at',
                'reviewed_at',
                'reviewed_by_subject',
                'review_note',
            ]);
        });
    }
};
