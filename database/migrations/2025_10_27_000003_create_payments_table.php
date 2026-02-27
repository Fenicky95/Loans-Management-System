<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('loan_id');
                $table->decimal('amount', 12, 2);
                $table->date('paid_on')->nullable();
                $table->date('payment_due_on')->nullable();
                $table->string('method', 50)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['loan_id', 'paid_on']);
                // Keep FKs optional due to SQLite quirks across connections; add if you want strictness later
                // $table->foreign('loan_id')->references('id')->on('loans')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
