<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('reference')->unique();
            $table->string('title');
            $table->string('status')->default('recibido');
            $table->text('free_text')->nullable();
            $table->json('filters')->nullable();
            $table->json('snapshot')->nullable();
            $table->string('request_hash', 64)->nullable()->index();
            $table->foreignUlid('converted_case_id')->nullable()->unique()
                ->constrained('operational_cases')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->text('status_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('service_request_selections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('service_offering_id')->nullable()
                ->constrained('service_offerings')->nullOnDelete();

            // Copia histórica: aunque el catálogo cambie, la solicitud conserva
            // exactamente lo que el usuario seleccionó.
            $table->string('family_code');
            $table->string('family_name');
            $table->string('module_code');
            $table->string('module_name');
            $table->string('component_code')->nullable();
            $table->string('component_name')->nullable();
            $table->string('service_code');
            $table->string('service_name');

            $table->string('scope')->nullable();
            $table->string('norm_code')->nullable();
            $table->string('norm_name')->nullable();
            $table->string('edition_label')->nullable();
            $table->string('clause_code')->nullable();
            $table->string('clause_title')->nullable();
            $table->string('assistance_type')->nullable();
            $table->string('document_class')->nullable();
            $table->text('details')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();

            $table->index('service_request_id');
        });

        Schema::create('service_request_attachments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();

            $table->index('service_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_attachments');
        Schema::dropIfExists('service_request_selections');
        Schema::dropIfExists('service_requests');
    }
};
