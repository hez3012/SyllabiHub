<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('template_packages', function (Blueprint $table): void {
            $table->string('source_kind', 32)->default('course_level')->after('program_key');
            $table->unsignedBigInteger('source_syllabus_id')->nullable()->after('source_kind');

            $table->index('source_kind', 'template_packages_source_kind_idx');
        });
    }

    public function down(): void
    {
        Schema::table('template_packages', function (Blueprint $table): void {
            $table->dropIndex('template_packages_source_kind_idx');
            $table->dropColumn(['source_kind', 'source_syllabus_id']);
        });
    }
};
