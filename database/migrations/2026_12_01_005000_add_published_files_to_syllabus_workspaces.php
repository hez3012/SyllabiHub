<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The published artefacts are frozen at approval time, so a faculty edit or a
 * later resubmission can never change what the public catalogue serves.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            $table->string('published_pdf_path')->nullable()->after('published_at');
            $table->string('published_docx_path')->nullable()->after('published_pdf_path');
        });
    }

    public function down(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            $table->dropColumn(['published_pdf_path', 'published_docx_path']);
        });
    }
};
