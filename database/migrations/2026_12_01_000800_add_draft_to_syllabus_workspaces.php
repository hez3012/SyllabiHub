<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            // Continuous autosave target. Revisions stay immutable snapshots.
            $table->longText('draft_content')->nullable()->after('current_revision_id');
            $table->timestamp('draft_saved_at')->nullable()->after('draft_content');
        });
    }

    public function down(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            $table->dropColumn(['draft_content', 'draft_saved_at']);
        });
    }
};
