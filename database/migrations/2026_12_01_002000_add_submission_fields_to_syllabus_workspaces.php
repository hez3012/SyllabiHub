<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            // Faculty submission to the Director (DEC-165). The chosen revision
            // and its generated DOCX/PDF are frozen at submission time.
            $table->timestamp('submitted_at')->nullable()->after('last_saved_at');
            $table->foreignId('submitted_revision_id')
                ->nullable()
                ->after('submitted_at')
                ->constrained('syllabus_workspace_revisions')
                ->nullOnDelete();
            $table->text('submission_note')->nullable()->after('submitted_revision_id');
            $table->string('submitted_docx_path')->nullable()->after('submission_note');
            $table->string('submitted_pdf_path')->nullable()->after('submitted_docx_path');
        });
    }

    public function down(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('submitted_revision_id');
            $table->dropColumn([
                'submitted_at',
                'submission_note',
                'submitted_docx_path',
                'submitted_pdf_path',
            ]);
        });
    }
};
