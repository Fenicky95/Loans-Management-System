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
        Schema::connection('sqlite')->table('loans', function (Blueprint $table) {
            if (!Schema::connection('sqlite')->hasColumn('loans', 'next_payment_due')) {
                $table->date('next_payment_due')->nullable()->after('first_payment_due_on');
            }
        });

        Schema::connection('nativephp')->table('loans', function (Blueprint $table) {
            if (!Schema::connection('nativephp')->hasColumn('loans', 'next_payment_due')) {
                $table->date('next_payment_due')->nullable()->after('first_payment_due_on');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('sqlite')->table('loans', function (Blueprint $table) {
            if (Schema::connection('sqlite')->hasColumn('loans', 'next_payment_due')) {
                $table->dropColumn('next_payment_due');
            }
        });

        Schema::connection('nativephp')->table('loans', function (Blueprint $table) {
            if (Schema::connection('nativephp')->hasColumn('loans', 'next_payment_due')) {
                $table->dropColumn('next_payment_due');
            }
        });
    }
};
