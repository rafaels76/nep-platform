<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_contracts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('company_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('service_request_id')->unique()
                ->constrained('service_requests')->restrictOnDelete();
            $table->foreignUlid('service_quotation_id')->unique()
                ->constrained('service_quotations')->restrictOnDelete();
            $table->foreignUlid('operational_case_id')->nullable()
                ->constrained('operational_cases')->nullOnDelete();
            $table->string('reference')->unique();
            $table->string('status')->default('formalizado');
            $table->unsignedInteger('accepted_version')->default(1);
            $table->json('terms')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->date('starts_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_contracts');
    }
};
