<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_quotations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('company_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('service_request_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('operational_case_id')->nullable()
                ->constrained('operational_cases')->nullOnDelete();
            $table->foreignUlid('parent_quotation_id')->nullable()
                ->constrained('service_quotations')->nullOnDelete();

            $table->string('reference');
            $table->unsignedInteger('version')->default(1);
            $table->string('status')->default('borrador');
            $table->string('route')->default('directa');
            $table->string('title');

            // Identificación del servicio y contacto comercial
            $table->string('service_family_code')->nullable();
            $table->string('service_module_code')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_role')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();

            // Alcance y entregables
            $table->text('need_objective')->nullable();
            $table->text('scope')->nullable();
            $table->text('exclusions')->nullable();
            $table->text('expected_results')->nullable();
            $table->text('client_inputs')->nullable();
            $table->text('dependencies')->nullable();
            $table->text('controls_review')->nullable();
            $table->text('team_responsibilities')->nullable();

            // Cronograma
            $table->text('start_condition')->nullable();
            $table->string('duration')->nullable();
            $table->string('end_condition')->nullable();
            $table->text('participation_supervision')->nullable();
            $table->text('availability_conditions')->nullable();

            // Condiciones comerciales
            $table->string('modality')->default('precio_fijo');
            $table->date('valid_until')->nullable();
            $table->string('currency', 3)->default('USD');
            $table->decimal('tax_rate', 6, 4)->default(0);
            $table->decimal('advance_pct', 6, 4)->default(0.5);
            $table->unsignedSmallInteger('collection_term_days')->default(30);
            $table->text('balance_terms')->nullable();
            $table->text('fiscal_treatment')->nullable();
            $table->text('confidentiality_ip')->nullable();
            $table->text('changes_cancellation')->nullable();
            $table->text('start_conditions')->nullable();
            $table->text('limits_excess')->nullable();
            $table->text('reimbursables')->nullable();
            $table->text('billing_method')->nullable();

            // Costeo y precio (uso interno)
            $table->decimal('commercial_supplement', 12, 2)->default(0);
            $table->decimal('alternate_base_price', 12, 2)->nullable();
            $table->text('price_justification')->nullable();
            $table->decimal('discount_usd', 12, 2)->default(0);
            $table->decimal('coordination_pct', 6, 4)->default(0.05);
            $table->decimal('other_charges_pct', 6, 4)->default(0.02);
            $table->decimal('reference_sale_total', 12, 2)->default(0);
            $table->decimal('honorarios_total', 12, 2)->default(0);
            $table->decimal('direct_costs_total', 12, 2)->default(0);
            $table->decimal('indirect_costs_total', 12, 2)->default(0);
            $table->decimal('base_price', 12, 2)->default(0);
            $table->decimal('net_price', 12, 2)->default(0);
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->decimal('estimated_result', 12, 2)->default(0);
            $table->decimal('margin_on_sale', 8, 4)->default(0);
            $table->decimal('markup_on_cost', 8, 4)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('client_total', 12, 2)->default(0);
            $table->decimal('advance_amount', 12, 2)->default(0);
            $table->decimal('balance_amount', 12, 2)->default(0);
            $table->string('calculation_status')->default('revisar');
            $table->json('calculation_notes')->nullable();
            $table->text('economic_rationale')->nullable();

            // Controles de aprobación interna (OPS-0019)
            $table->json('checks')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['reference', 'version']);
            $table->index(['company_id', 'status']);
            $table->index(['service_request_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('quotation_professional_lines', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('quotation_id')->constrained('service_quotations')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('specialty')->nullable();
            /** junior | intermedio | senior | critico */
            $table->string('category')->default('intermedio');
            $table->string('activity_period')->nullable();
            $table->decimal('hours', 8, 2)->default(0);
            $table->decimal('honorario_usd_hh', 10, 2)->default(0);
            $table->decimal('tarifa_usd_hh', 10, 2)->default(0);
            $table->decimal('cost_total', 12, 2)->default(0);
            $table->decimal('sale_reference_total', 12, 2)->default(0);
            $table->text('availability_evidence')->nullable();
            $table->string('control')->default('revisar');
            $table->timestamps();

            $table->index(['quotation_id', 'sort_order']);
        });

        Schema::create('quotation_costs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('quotation_id')->constrained('service_quotations')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            /** directo | indirecto */
            $table->string('type')->default('directo');
            $table->string('concept')->nullable();
            $table->text('justification_source')->nullable();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_cost_usd', 12, 2)->default(0);
            $table->decimal('total_usd', 12, 2)->default(0);
            $table->string('control')->default('revisar');
            $table->timestamps();

            $table->index(['quotation_id', 'type']);
        });

        Schema::create('quotation_deliverables', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('quotation_id')->constrained('service_quotations')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('title')->nullable();
            $table->text('acceptance_criteria')->nullable();
            $table->string('accepted_by')->nullable();
            $table->timestamps();

            $table->index(['quotation_id', 'sort_order']);
        });

        Schema::create('quotation_milestones', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('quotation_id')->constrained('service_quotations')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('name')->nullable();
            $table->text('activity')->nullable();
            $table->string('date_or_condition')->nullable();
            $table->string('responsible')->nullable();
            $table->timestamps();

            $table->index(['quotation_id', 'sort_order']);
        });

        Schema::create('quotation_approvals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('quotation_id')->constrained('service_quotations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('quotation_version')->default(1);
            /** aprobada | rechazada */
            $table->string('decision');
            $table->string('authority');
            $table->text('comments')->nullable();
            $table->json('checks')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['quotation_id', 'quotation_version']);
        });

        Schema::create('quotation_acceptances', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('quotation_id')->constrained('service_quotations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('quotation_version')->default(1);
            /** aceptada | rechazada | cambios_solicitados */
            $table->string('decision');
            $table->string('accepted_by_name');
            $table->string('accepted_by_position')->nullable();
            $table->text('comments')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_original_name')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['quotation_id', 'quotation_version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_acceptances');
        Schema::dropIfExists('quotation_approvals');
        Schema::dropIfExists('quotation_milestones');
        Schema::dropIfExists('quotation_deliverables');
        Schema::dropIfExists('quotation_costs');
        Schema::dropIfExists('quotation_professional_lines');
        Schema::dropIfExists('service_quotations');
    }
};
