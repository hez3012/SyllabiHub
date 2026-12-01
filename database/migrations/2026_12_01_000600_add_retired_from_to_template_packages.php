<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('template_packages', function (Blueprint $table): void {
            // Remembers where a retired version came from so an admin can
            // restore it to its previous readiness state.
            $table->string('retired_from_status', 32)->nullable()->after('readiness_status');
        });
    }

    public function down(): void
    {
        Schema::table('template_packages', function (Blueprint $table): void {
            $table->dropColumn('retired_from_status');
        });
    }
};
