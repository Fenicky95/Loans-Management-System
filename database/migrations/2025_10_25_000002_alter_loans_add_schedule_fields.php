<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('loans')) {
            return; // Skip if loans table doesn't exist (superseded by newer migration)
        }
        Schema::table('loans', function (Blueprint $table) {
            if (!Schema::hasColumn('loans', 'num_installments')) {
                $table->integer('num_installments')->nullable()->after('interest_rate');
            }
            if (!Schema::hasColumn('loans', 'installment_type')) {
                $table->string('installment_type', 20)->nullable()->after('num_installments'); // weekly|biweekly|monthly
            }
            if (!Schema::hasColumn('loans', 'disbursement_date')) {
                $table->date('disbursement_date')->nullable()->after('installment_type');
            }
            if (!Schema::hasColumn('loans', 'first_payment_due_on')) {
                $table->date('first_payment_due_on')->nullable()->after('disbursement_date');
            }
            if (!Schema::hasColumn('loans', 'installment_amount')) {
                $table->decimal('installment_amount', 12, 2)->nullable()->after('first_payment_due_on');
            }
            if (!Schema::hasColumn('loans', 'total_penalty')) {
                $table->decimal('total_penalty', 12, 2)->default(0)->after('installment_amount');
            }
            if (!Schema::hasColumn('loans', 'grand_total')) {
                $table->decimal('grand_total', 12, 2)->nullable()->after('total_penalty');
            }
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            if (Schema::hasColumn('loans', 'grand_total')) $table->dropColumn('grand_total');
            if (Schema::hasColumn('loans', 'total_penalty')) $table->dropColumn('total_penalty');
            if (Schema::hasColumn('loans', 'installment_amount')) $table->dropColumn('installment_amount');
            if (Schema::hasColumn('loans', 'first_payment_due_on')) $table->dropColumn('first_payment_due_on');
            if (Schema::hasColumn('loans', 'disbursement_date')) $table->dropColumn('disbursement_date');
            if (Schema::hasColumn('loans', 'installment_type')) $table->dropColumn('installment_type');
            if (Schema::hasColumn('loans', 'num_installments')) $table->dropColumn('num_installments');
        });
    }
};
