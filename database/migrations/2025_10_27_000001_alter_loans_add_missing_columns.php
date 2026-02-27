<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('loans')) {
            return;
        }
        Schema::table('loans', function (Blueprint $table) {
            if (!Schema::hasColumn('loans', 'contract_number')) {
                $table->string('contract_number')->nullable()->after('client_id');
            }
            if (!Schema::hasColumn('loans', 'loan_number')) {
                $table->string('loan_number')->nullable()->after('contract_number');
            }
            if (!Schema::hasColumn('loans', 'num_installments')) {
                $table->integer('num_installments')->nullable()->after('interest_rate');
            }
            if (!Schema::hasColumn('loans', 'installment_type')) {
                $table->string('installment_type', 20)->nullable()->after('num_installments');
            }
            if (!Schema::hasColumn('loans', 'disbursement_date')) {
                $table->date('disbursement_date')->nullable()->after('installment_type');
            }
            if (!Schema::hasColumn('loans', 'first_payment_due_on')) {
                $table->date('first_payment_due_on')->nullable()->after('disbursement_date');
            }
            if (!Schema::hasColumn('loans', 'weekly_payment')) {
                $table->decimal('weekly_payment', 12, 2)->nullable()->after('first_payment_due_on');
            }
            if (!Schema::hasColumn('loans', 'total_penalty')) {
                $table->decimal('total_penalty', 12, 2)->default(0)->after('weekly_payment');
            }
            if (!Schema::hasColumn('loans', 'total')) {
                $table->decimal('total', 12, 2)->nullable()->after('total_penalty');
            }
            if (!Schema::hasColumn('loans', 'grand_total')) {
                $table->decimal('grand_total', 12, 2)->nullable()->after('total');
            }
            if (!Schema::hasColumn('loans', 'status')) {
                $table->string('status', 20)->default('open')->after('grand_total');
            }
            if (!Schema::hasColumn('loans', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }
        });

        // Index creation skipped to avoid duplicate-index errors across environments.
    }

    public function down(): void
    {
        // Non-destructive down to avoid data loss; leave columns in place
    }
};
