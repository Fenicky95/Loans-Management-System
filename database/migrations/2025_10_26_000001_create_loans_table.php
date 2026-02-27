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
        if (Schema::hasTable('loans')) {
            return; // Table already exists; skip creation
        }
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id');
            // Business identifiers
            $table->string('contract_number')->unique();
            $table->string('loan_number')->nullable()->unique();
            
            // Core terms
            $table->decimal('principal_amount', 12, 2);
            $table->decimal('interest_rate', 5, 2)->default(0); // percent
            $table->integer('num_installments')->nullable();
            $table->string('installment_type', 20)->nullable(); // weekly, monthly
            
            // Dates
            $table->date('disbursement_date')->nullable();
            $table->date('first_payment_due_on')->nullable();
            $table->date('next_payment_due')->nullable();
            
            // Payment amounts
            $table->decimal('weekly_payment', 12, 2)->nullable();
            $table->decimal('total_penalty', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->nullable();
            $table->decimal('grand_total', 12, 2)->nullable();
            $table->decimal('balance_amount', 12, 2)->nullable();
            $table->decimal('interest_amount', 12, 2)->nullable();
            
            // Status and notes
            $table->string('status', 20)->default('open');
            $table->text('notes')->nullable();
            
            $table->timestamps();

            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            $table->index(['client_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
