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
        if (!Schema::hasTable('client_notes')) {
            Schema::create('client_notes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('client_id'); // references clients.id (no FK to support multi-DB contexts)
                $table->text('body');
                $table->string('status', 20)->default('pending'); // pending | good | delinquent
                $table->unsignedBigInteger('created_by')->nullable(); // users.id
                $table->timestamps();

                $table->index(['client_id', 'status']);
                $table->index('created_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_notes');
    }
};
