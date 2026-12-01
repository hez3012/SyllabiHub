<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            // `authoring` = HAP Administrator writing a template,
            // `faculty` = a faculty member working from the official template.
            $table->string('kind', 16)->default('authoring')->after('program_key');

            $table->foreignId('source_template_package_id')
                ->nullable()
                ->after('kind')
                ->constrained('template_packages')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('syllabus_workspaces', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('source_template_package_id');
            $table->dropColumn('kind');
        });
    }
};
