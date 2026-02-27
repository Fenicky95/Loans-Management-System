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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_id')->unique(); // Custom client ID like RM1029
            
            // Personal Information
            $table->enum('title', ['MR', 'MS', 'MRS', 'DR', 'MISS'])->default('MR');
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('phone_1')->nullable();
            $table->string('phone_2')->nullable();
            $table->string('email')->nullable();
            
            // Address Information
            $table->string('address_1')->nullable();
            $table->string('address_2')->nullable();
            
            // Employment Information
            $table->string('place_of_employment')->nullable();
            $table->string('work_telephone')->nullable();
            $table->date('work_permit_exp_date')->nullable();
            $table->boolean('work_permit_na')->default(false);
            
            // Reference Information
            $table->enum('ref_title', ['MR', 'MS', 'MRS', 'DR', 'MISS'])->nullable();
            $table->string('ref_first_name')->nullable();
            $table->string('ref_last_name')->nullable();
            $table->string('ref_phone')->nullable();
            
            // Guarantor Information
            $table->enum('guarantor_title', ['MR', 'MS', 'MRS', 'DR', 'MISS'])->nullable();
            $table->string('guarantor_first_name')->nullable();
            $table->string('guarantor_last_name')->nullable();
            $table->string('guarantor_phone')->nullable();
            $table->string('guarantor_address_1')->nullable();
            $table->string('guarantor_address_2')->nullable();
            $table->string('guarantor_place_of_employment')->nullable();
            
            // Image storage
            $table->string('image_path')->nullable();
            
            // Search optimization
            $table->index(['last_name', 'first_name']);
            $table->index('client_id');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
