<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The preparation and validation stages are gone: a file that FRRS already
 * finalized is usable as soon as it is retrieved.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('template_packages')
            ->whereIn('readiness_status', ['under_preparation', 'under_validation'])
            ->update(['readiness_status' => 'ready']);
    }

    public function down(): void
    {
        // Not reversible: the previous per-row stage is not recorded.
    }
};
