<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            // FRRS binding chosen at creation (DEC-167).
            $table->unsignedBigInteger('frrs_course_id')->nullable()->after('program_key');
            $table->unsignedBigInteger('frrs_program_id')->nullable()->after('frrs_course_id');
            $table->unsignedBigInteger('frrs_section_id')->nullable()->after('frrs_program_id');
        });
    }

    public function down(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            $table->dropColumn(['frrs_course_id', 'frrs_program_id', 'frrs_section_id']);
        });
    }
};
