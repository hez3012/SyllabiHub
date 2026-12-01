<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('template_packages', function (Blueprint $table): void {
            // Set when FRRS no longer holds an available source for this
            // course and program. The snapshot is kept as history but is
            // removed from the official and pending lists (DEC-085).
            $table->timestamp('source_removed_at')->nullable()->after('official_since');
            $table->index('source_removed_at', 'template_packages_source_removed_idx');
        });
    }

    public function down(): void
    {
        Schema::table('template_packages', function (Blueprint $table): void {
            $table->dropIndex('template_packages_source_removed_idx');
            $table->dropColumn('source_removed_at');
        });
    }
};
