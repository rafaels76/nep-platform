<?php

namespace Tests\Feature\Quotations;

use App\Enums\QuotationStatus;
use App\Enums\ServiceRequestStatus;
use App\Models\Company;
use App\Models\OperationalCase;
use App\Models\ServiceContract;
use App\Models\ServiceModule;
use App\Models\ServiceQuotation;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\ConvertServiceRequestToCase;
use App\Services\CreateQuotationFromServiceRequest;
use App\Services\QuotationWorkflow;
use App\Services\SaveQuotationDraft;
use Database\Seeders\RateParameterSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesCompanyContext;
use Tests\TestCase;

class QuotationWorkflowTest extends TestCase
{
    use CreatesCompanyContext, RefreshDatabase;

    private Company $company;

    private User $user;

    private User $admin;

    private ServiceModule $module;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(RateParameterSeeder::class);

        $this->company = $this->provisionCompany('Empresa Cotizaciones');
        $this->user = $this->companyUser($this->company);
        $this->admin = $this->adminUser();
        $this->module = ServiceModule::where('code', '01-01')->firstOrFail();

        $this->activateCompany($this->user, $this->company);
    }

    private function classifiedRequest(): ServiceRequest
    {
        $request = $this->submitRequest($this->user, $this->company, $this->module, [
            'free_text' => 'Necesitamos implementar un sistema de gestión de calidad.',
        ]);

        $request->update([
            'status' => ServiceRequestStatus::Clasificado,
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        return $request->fresh();
    }

    private function draftQuotation(?ServiceRequest $request = null): ServiceQuotation
    {
        $request ??= $this->classifiedRequest();
        $this->activateCompany($this->admin, $this->company);
        $quote = app(CreateQuotationFromServiceRequest::class)->handle($request, $this->admin);

        return app(SaveQuotationDraft::class)->handle($quote, $this->admin, [
            'scope' => 'Diseño e implementación del SGC.',
            'need_objective' => 'Preparar el SGC para certificación ISO 9001.',
            'tax_rate' => 0.16,
            'advance_pct' => 0.5,
            'coordination_pct' => 0.05,
            'other_charges_pct' => 0.02,
            'modality' => 'precio_fijo',
            'currency' => 'USD',
            'collection_term_days' => 30,
            'checks' => [
                'technical_base' => true,
                'capacity' => true,
                'costs_no_duplication' => true,
                'fiscal_margin' => true,
                'contractual_conditions' => true,
            ],
        ], [
            'lines' => [[
                'specialty' => 'Auditor líder SGC',
                'category' => 'intermedio',
                'activity_period' => 'Fase de implementación',
                'hours' => 10,
                'honorario_usd_hh' => 16,
                'tarifa_usd_hh' => 40,
                'availability_evidence' => 'Capacidad confirmada OP04',
            ]],
            'costs' => [
                [
                    'type' => 'directo',
                    'concept' => 'Movilización',
                    'justification_source' => 'Traslado a planta',
                    'quantity' => 1,
                    'unit_cost_usd' => 100,
                ],
                [
                    'type' => 'indirecto',
                    'concept' => 'Contingencia',
                    'justification_source' => 'Riesgo de agenda',
                    'quantity' => 1,
                    'unit_cost_usd' => 50,
                ],
            ],
            'deliverables' => [[
                'title' => 'Informe de diagnóstico',
                'acceptance_criteria' => 'Aprobado por gerencia',
                'accepted_by' => 'Gerente de empresa',
            ]],
            'milestones' => [[
                'name' => 'Hito 1',
                'activity' => 'Diagnóstico inicial',
                'date_or_condition' => 'Semana 1',
                'responsible' => 'Auditor líder',
            ]],
        ]);
    }

    public function test_admin_can_start_a_quotation_and_request_moves_to_quotation_status(): void
    {
        $request = $this->classifiedRequest();

        $this->activateCompany($this->admin, $this->company);
        $quote = app(CreateQuotationFromServiceRequest::class)->handle($request, $this->admin);

        $this->assertSame(QuotationStatus::Borrador, $quote->status);
        $this->assertSame(1, $quote->version);
        $this->assertStringStartsWith('COT-', $quote->reference);
        $this->assertSame($request->id, $quote->service_request_id);
        $this->assertSame($this->company->id, $quote->company_id);
        $this->assertSame($request->title, $quote->title);
        $this->assertSame(ServiceRequestStatus::EnCotizacion, $request->fresh()->status);
        $this->assertEqualsWithDelta(0.5, (float) $quote->advance_pct, 0.0001);
        $this->assertEqualsWithDelta(0.05, (float) $quote->coordination_pct, 0.0001);
        $this->assertEqualsWithDelta(0.02, (float) $quote->other_charges_pct, 0.0001);
        $this->assertSame('revisar', $quote->calculation_status);

        // Idempotente mientras exista una cotización activa.
        $again = app(CreateQuotationFromServiceRequest::class)->handle($request, $this->admin);
        $this->assertSame($quote->id, $again->id);
    }

    public function test_company_user_cannot_start_a_quotation(): void
    {
        $request = $this->classifiedRequest();

        $this->expectException(AuthorizationException::class);
        app(CreateQuotationFromServiceRequest::class)->handle($request, $this->user);
    }

    public function test_saving_draft_calculates_costs_margin_taxes_and_advance(): void
    {
        $quote = $this->draftQuotation();

        $this->assertSame('ok', $quote->calculation_status);
        $this->assertEmpty($quote->calculation_notes);
        $this->assertEqualsWithDelta(160.00, (float) $quote->honorarios_total, 0.001);
        $this->assertEqualsWithDelta(100.00, (float) $quote->direct_costs_total, 0.001);
        $this->assertEqualsWithDelta(50.00, (float) $quote->indirect_costs_total, 0.001);
        $this->assertEqualsWithDelta(400.00, (float) $quote->reference_sale_total, 0.001);
        $this->assertEqualsWithDelta(400.00, (float) $quote->base_price, 0.001);
        $this->assertEqualsWithDelta(400.00, (float) $quote->net_price, 0.001);
        // 160 + 100 + 50 + 400 * (0.05 + 0.02) = 338
        $this->assertEqualsWithDelta(338.00, (float) $quote->total_cost, 0.001);
        $this->assertEqualsWithDelta(62.00, (float) $quote->estimated_result, 0.001);
        $this->assertEqualsWithDelta(0.155, (float) $quote->margin_on_sale, 0.0001);
        $this->assertEqualsWithDelta(62 / 338, (float) $quote->markup_on_cost, 0.0001);
        $this->assertEqualsWithDelta(64.00, (float) $quote->tax_amount, 0.001);
        $this->assertEqualsWithDelta(464.00, (float) $quote->client_total, 0.001);
        $this->assertEqualsWithDelta(232.00, (float) $quote->advance_amount, 0.001);
        $this->assertEqualsWithDelta(232.00, (float) $quote->balance_amount, 0.001);

        $this->assertCount(1, $quote->professionalLines);
        $this->assertSame('ok', $quote->professionalLines->first()->control);
        $this->assertEqualsWithDelta(160.00, (float) $quote->professionalLines->first()->cost_total, 0.001);
        $this->assertCount(2, $quote->costs);
        $this->assertCount(1, $quote->deliverables);
        $this->assertCount(1, $quote->milestones);
    }

    public function test_price_validation_requires_justification_when_discount_or_alternate_price_is_used(): void
    {
        $request = $this->classifiedRequest();
        $this->activateCompany($this->admin, $this->company);
        $quote = app(CreateQuotationFromServiceRequest::class)->handle($request, $this->admin);

        $quote = app(SaveQuotationDraft::class)->handle($quote, $this->admin, [
            'scope' => 'Alcance',
            'discount_usd' => 50,
            'tax_rate' => 0,
        ], [
            'lines' => [[
                'specialty' => 'Consultor',
                'category' => 'junior',
                'hours' => 2,
                'honorario_usd_hh' => 11,
                'tarifa_usd_hh' => 28,
            ]],
        ]);

        $this->assertSame('revisar', $quote->calculation_status);
        $this->assertStringContainsString('Justifica', implode(' ', $quote->calculation_notes));
    }

    public function test_full_flow_approval_issue_acceptance_and_conversion(): void
    {
        $quote = $this->draftQuotation();
        $workflow = app(QuotationWorkflow::class);
        $this->activateCompany($this->admin, $this->company);

        $quote = $workflow->submitForReview($quote, $this->admin);
        $this->assertSame(QuotationStatus::EnRevision, $quote->status);

        $quote = $workflow->submitForApproval($quote, $this->admin);
        $this->assertSame(QuotationStatus::PendienteAprobacion, $quote->status);

        $quote = $workflow->approve($quote, $this->admin, [
            'technical_base' => true,
            'capacity' => true,
            'costs_no_duplication' => true,
            'fiscal_margin' => true,
            'contractual_conditions' => true,
        ], 'Dirección General', 'Revisión anual conforme');
        $this->assertSame(QuotationStatus::Aprobada, $quote->status);
        $this->assertSame($this->admin->id, $quote->approved_by);
        $this->assertNotNull($quote->approved_at);
        $this->assertCount(1, $quote->approvals);
        $this->assertSame('aprobada', $quote->approvals->first()->decision);
        $this->assertNotNull($quote->snapshot);

        $quote = $workflow->issue($quote, $this->admin, now()->addDays(15)->toDateString());
        $this->assertSame(QuotationStatus::Emitida, $quote->status);
        $this->assertNotNull($quote->issued_at);
        $this->assertSame(now()->addDays(15)->toDateString(), $quote->valid_until->toDateString());
        $this->assertSame($quote->valid_until->toDateString(), data_get($quote->snapshot, 'quotation.conditions.valid_until'));

        // Antes de la aceptación del cliente no se puede convertir en caso.
        $request = $quote->serviceRequest->fresh();
        $this->assertFalse($request->canBeConverted());
        try {
            app(ConvertServiceRequestToCase::class)->handle($request, $this->admin);
            $this->fail('La conversión debió bloquearse sin aceptación del cliente.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('conversion', $exception->errors());
        }
        $this->assertDatabaseCount('operational_cases', 0);

        // Aceptación del cliente.
        $this->activateCompany($this->user, $this->company);
        $quote = $workflow->accept($quote, $this->user, [
            'accepted_by_name' => 'María Pérez',
            'accepted_by_position' => 'Gerente General',
            'accept_authority' => true,
            'comments' => 'Conforme',
        ]);

        $this->assertSame(QuotationStatus::Aceptada, $quote->status);
        $this->assertNotNull($quote->accepted_at);
        $this->assertCount(1, $quote->acceptances);
        $this->assertSame('aceptada', $quote->acceptances->first()->decision);
        $this->assertSame('María Pérez', $quote->acceptances->first()->accepted_by_name);
        $request->refresh();
        $this->assertSame(ServiceRequestStatus::CotizacionAceptada, $request->status);
        $this->assertTrue($request->canBeConverted());
        $this->assertDatabaseHas('service_contracts', [
            'service_request_id' => $request->id,
            'service_quotation_id' => $quote->id,
            'accepted_version' => 1,
        ]);
        $contract = ServiceContract::where('service_quotation_id', $quote->id)->firstOrFail();
        $this->assertStringStartsWith('CTR-', $contract->reference);
        $this->assertEqualsWithDelta(464.00, (float) data_get($contract->terms, 'client_total'), 0.001);

        // Conversión a caso con trazabilidad de cotización y contrato.
        $this->activateCompany($this->admin, $this->company);
        $case = app(ConvertServiceRequestToCase::class)->handle($request->fresh(), $this->admin);
        $this->assertInstanceOf(OperationalCase::class, $case);
        $this->assertSame($quote->id, data_get($case->metadata, 'quotation.id'));
        $this->assertSame($contract->reference, data_get($case->metadata, 'contract.reference'));
        $this->assertSame($case->id, $quote->fresh()->operational_case_id);
        $this->assertSame($case->id, $contract->fresh()->operational_case_id);
        $this->assertSame(ServiceRequestStatus::Convertido, $request->fresh()->status);
    }

    public function test_approval_requires_all_checks_and_records_rejection(): void
    {
        $quote = $this->draftQuotation();
        $workflow = app(QuotationWorkflow::class);
        $this->activateCompany($this->admin, $this->company);

        $quote = $workflow->submitForApproval($quote, $this->admin);
        $this->assertSame(QuotationStatus::PendienteAprobacion, $quote->status);

        try {
            $workflow->approve($quote, $this->admin, [
                'technical_base' => true,
                'capacity' => false,
                'costs_no_duplication' => true,
                'fiscal_margin' => true,
                'contractual_conditions' => true,
            ], 'Dirección', null);
            $this->fail('La aprobación debió exigir todos los controles.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('checks', $exception->errors());
        }
        $this->assertSame(QuotationStatus::PendienteAprobacion, $quote->fresh()->status);

        $quote = $workflow->rejectApproval($quote, $this->admin, 'Dirección', 'Ajustar margen');
        $this->assertSame(QuotationStatus::Borrador, $quote->status);
        $this->assertDatabaseHas('quotation_approvals', [
            'quotation_id' => $quote->id,
            'decision' => 'rechazada',
            'comments' => 'Ajustar margen',
        ]);
    }

    public function test_client_can_request_changes_and_admin_creates_new_version(): void
    {
        $quote = $this->draftQuotation();
        $workflow = app(QuotationWorkflow::class);
        $this->activateCompany($this->admin, $this->company);
        $quote = $workflow->submitForApproval($quote, $this->admin);
        $quote = $workflow->approve($quote, $this->admin, [
            'technical_base' => true,
            'capacity' => true,
            'costs_no_duplication' => true,
            'fiscal_margin' => true,
            'contractual_conditions' => true,
        ], 'Dirección', null);
        $quote = $workflow->issue($quote, $this->admin, now()->addDays(10)->toDateString());

        $this->activateCompany($this->user, $this->company);
        $quote = $workflow->requestChanges($quote, $this->user, [
            'accepted_by_name' => 'María Pérez',
            'comments' => 'Ampliar alcance a sede norte',
        ]);
        $this->assertSame(QuotationStatus::CambiosSolicitados, $quote->status);
        $this->assertDatabaseHas('quotation_acceptances', [
            'quotation_id' => $quote->id,
            'decision' => 'cambios_solicitados',
        ]);

        $this->activateCompany($this->admin, $this->company);
        $new = $workflow->createRevision($quote, $this->admin);
        $this->assertSame(2, $new->version);
        $this->assertSame($quote->reference, $new->reference);
        $this->assertSame($quote->id, $new->parent_quotation_id);
        $this->assertSame(QuotationStatus::Borrador, $new->status);
        $this->assertSame(QuotationStatus::Reemplazada, $quote->fresh()->status);
        $this->assertCount(1, $new->professionalLines);
        $this->assertCount(2, $new->costs);
        $this->assertCount(1, $new->deliverables);
        $this->assertSame('ok', $new->calculation_status);
        $this->assertSame(ServiceRequestStatus::EnCotizacion, $new->serviceRequest->fresh()->status);
    }

    public function test_other_company_user_cannot_accept_the_offer(): void
    {
        $quote = $this->draftQuotation();
        $workflow = app(QuotationWorkflow::class);
        $this->activateCompany($this->admin, $this->company);
        $quote = $workflow->submitForApproval($quote, $this->admin);
        $quote = $workflow->approve($quote, $this->admin, [
            'technical_base' => true,
            'capacity' => true,
            'costs_no_duplication' => true,
            'fiscal_margin' => true,
            'contractual_conditions' => true,
        ], 'Dirección', null);
        $quote = $workflow->issue($quote, $this->admin, now()->addDays(10)->toDateString());

        $otherCompany = $this->provisionCompany('Empresa Ajena');
        $otherUser = $this->companyUser($otherCompany);
        $this->activateCompany($otherUser, $otherCompany);

        $this->expectException(AuthorizationException::class);
        $workflow->accept($quote, $otherUser, [
            'accepted_by_name' => 'Otro Usuario',
            'accepted_by_position' => 'Gerente',
            'accept_authority' => true,
        ]);
    }

    public function test_expired_offer_cannot_be_accepted_and_is_marked_expired(): void
    {
        $quote = $this->draftQuotation();
        $workflow = app(QuotationWorkflow::class);
        $this->activateCompany($this->admin, $this->company);
        $quote = $workflow->submitForApproval($quote, $this->admin);
        $quote = $workflow->approve($quote, $this->admin, [
            'technical_base' => true,
            'capacity' => true,
            'costs_no_duplication' => true,
            'fiscal_margin' => true,
            'contractual_conditions' => true,
        ], 'Dirección', null);
        $quote = $workflow->issue($quote, $this->admin, now()->toDateString());
        $quote->update(['valid_until' => now()->subDay()->toDateString()]);

        $this->activateCompany($this->user, $this->company);

        try {
            $workflow->accept($quote->fresh(), $this->user, [
                'accepted_by_name' => 'María Pérez',
                'accepted_by_position' => 'Gerente',
                'accept_authority' => true,
            ]);
            $this->fail('Una oferta vencida no debe aceptarse.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quotation', $exception->errors());
        }
        $this->assertSame(QuotationStatus::Vencida, $quote->fresh()->status);
    }

    public function test_cancelling_quotation_returns_request_to_classified(): void
    {
        $quote = $this->draftQuotation();
        $this->activateCompany($this->admin, $this->company);

        $quote = app(QuotationWorkflow::class)->cancel($quote, $this->admin, 'El cliente desistió');

        $this->assertSame(QuotationStatus::Cancelada, $quote->status);
        $this->assertSame(ServiceRequestStatus::Clasificado, $quote->serviceRequest->fresh()->status);
    }
}
