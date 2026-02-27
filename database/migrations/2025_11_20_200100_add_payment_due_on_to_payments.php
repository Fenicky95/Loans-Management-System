<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('sqlite')->table('payments', function (Blueprint $table) {
            if (!Schema::connection('sqlite')->hasColumn('payments', 'payment_due_on')) {
                $table->date('payment_due_on')->nullable()->after('paid_on');
            }
        });

        Schema::connection('nativephp')->table('payments', function (Blueprint $table) {
            if (!Schema::connection('nativephp')->hasColumn('payments', 'payment_due_on')) {
                $table->date('payment_due_on')->nullable()->after('paid_on');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('sqlite')->table('payments', function (Blueprint $table) {
            if (Schema::connection('sqlite')->hasColumn('payments', 'payment_due_on')) {
                $table->dropColumn('payment_due_on');
            }
        });

        Schema::connection('nativephp')->table('payments', function (Blueprint $table) {
            if (Schema::connection('nativephp')->hasColumn('payments', 'payment_due_on')) {
                $table->dropColumn('payment_due_on');
            }
        });
    }
};
