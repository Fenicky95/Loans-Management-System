<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Deprecated migration (superseded by 2025_10_26_000001_create_loans_table)
        // Intentionally left blank to avoid creating an outdated loans schema on fresh installs/tests.
        if (Schema::hasTable('loans')) {
            return;
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
