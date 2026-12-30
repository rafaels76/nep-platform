<?php

namespace Tests\Feature\Quotations;

use App\Enums\QuotationStatus;
use App\Enums\ServiceRequestStatus;
use App\Livewire\Admin\Quotations\Index as AdminQuotationsIndex;
use App\Livewire\Admin\Quotations\Show as AdminQuotationsShow;
use App\Livewire\Quotations\Index as PortalQuotationsIndex;
use App\Livewire\Quotations\Show as PortalQuotationsShow;
use App\Models\Company;
use App\Models\ServiceModule;
use App\Models\ServiceQuotation;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\CreateQuotationFromServiceRequest;
use App\Services\QuotationWorkflow;
use App\Services\SaveQuotationDraft;
use Database\Seeders\RateParameterSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCompanyContext;
use Tests\TestCase;

class QuotationUiTest extends TestCase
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

        $this->company = $this->provisionCompany('Empresa UI');
        $this->user = $this->companyUser($this->company);
        $this->admin = $this->adminUser();
        $this->module = ServiceModule::where('code', '01-01')->firstOrFail();

        $this->activateCompany($this->user, $this->company);
    }

    private function classifiedRequest(): ServiceRequest
    {
        $request = $this->submitRequest($this->user, $this->company, $this->module, [
            'free_text' => 'Necesitamos apoyo para implementar ISO 9001.',
        ]);

        $request->update([
            'status' => ServiceRequestStatus::Clasificado,
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        return $request->fresh();
    }

    private function issuedQuotation(): ServiceQuotation
    {
        $request = $this->classifiedRequest();
        $this->activateCompany($this->admin, $this->company);
        $quote = app(CreateQuotationFromServiceRequest::class)->handle($request, $this->admin);

        $quote = app(SaveQuotationDraft::class)->handle($quote, $this->admin, [
            'title' => 'Implementación SGC',
            'scope' => 'Alcance acordado',
            'need_objective' => 'Objetivo acordado',
            'tax_rate' => 0,
            'advance_pct' => 0.5,
            'coordination_pct' => 0.05,
            'other_charges_pct' => 0.02,
            'checks' => [
                'technical_base' => true,
                'capacity' => true,
                'costs_no_duplication' => true,
                'fiscal_margin' => true,
                'contractual_conditions' => true,
            ],
        ], [
            'lines' => [[
                'specialty' => 'Consultor SGC',
                'category' => 'intermedio',
                'hours' => 5,
                'honorario_usd_hh' => 16,
                'tarifa_usd_hh' => 40,
            ]],
        ]);

        $workflow = app(QuotationWorkflow::class);
        $quote = $workflow->submitForApproval($quote, $this->admin);
        $quote = $workflow->approve($quote, $this->admin, [
            'technical_base' => true,
            'capacity' => true,
            'costs_no_duplication' => true,
            'fiscal_margin' => true,
            'contractual_conditions' => true,
        ], 'Dirección', null);

        return $workflow->issue($quote, $this->admin, now()->addDays(10)->toDateString());
    }

    public function test_admin_can_access_quotation_module_and_company_user_is_forbidden(): void
    {
        $this->activateCompany($this->admin, $this->company);

        $this->actingAs($this->admin)
            ->withSession($this->sessionFor($this->company))
            ->get(route('admin.cotizaciones.index'))
            ->assertOk()
            ->assertSee('Cotizaciones y ofertas');

        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('admin.cotizaciones.index'))
            ->assertForbidden();

        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('cotizaciones.index'))
            ->assertOk();
    }

    public function test_admin_can_start_quotation_from_module_index(): void
    {
        $request = $this->classifiedRequest();
        $this->activateCompany($this->admin, $this->company);

        Livewire::actingAs($this->admin)
            ->test(AdminQuotationsIndex::class)
            ->assertSee('Iniciar expediente de cotización')
            ->set('requestId', $request->id)
            ->call('startQuotation')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('service_quotations', [
            'service_request_id' => $request->id,
            'company_id' => $this->company->id,
            'status' => QuotationStatus::Borrador->value,
        ]);
        $this->assertSame(ServiceRequestStatus::EnCotizacion, $request->fresh()->status);
    }

    public function test_admin_show_component_saves_draft_and_recalculates(): void
    {
        $request = $this->classifiedRequest();
        $this->activateCompany($this->admin, $this->company);
        $quote = app(CreateQuotationFromServiceRequest::class)->handle($request, $this->admin);

        Livewire::actingAs($this->admin)
            ->test(AdminQuotationsShow::class, ['quotation' => $quote])
            ->set('scope', 'Implementación completa')
            ->set('lines', [[
                'specialty' => 'Auditor',
                'category' => 'senior',
                'activity_period' => 'Diagnóstico',
                'hours' => 2,
                'honorario_usd_hh' => 24,
                'tarifa_usd_hh' => 58,
                'availability_evidence' => 'Confirmada',
            ]])
            ->call('save')
            ->assertHasNoErrors();

        $quote->refresh();

        $this->assertEqualsWithDelta(116.00, (float) $quote->reference_sale_total, 0.001);
        $this->assertEqualsWithDelta(48.00, (float) $quote->honorarios_total, 0.001);
        $this->assertSame('ok', $quote->calculation_status);
        $this->assertCount(1, $quote->professionalLines);
    }

    public function test_company_portal_lists_and_accepts_emitted_offer(): void
    {
        $quote = $this->issuedQuotation();

        $this->activateCompany($this->user, $this->company);

        Livewire::actingAs($this->user)
            ->test(PortalQuotationsIndex::class)
            ->assertSee($quote->reference)
            ->assertSee('Implementación SGC');

        Livewire::actingAs($this->user)
            ->test(PortalQuotationsShow::class, ['quotation' => $quote])
            ->assertSee('Propuesta técnica y económica')
            ->set('acceptedByName', 'Ana Torres')
            ->set('acceptedByPosition', 'Gerente General')
            ->set('acceptAuthority', true)
            ->call('accept')
            ->assertHasNoErrors();

        $quote->refresh();

        $this->assertSame(QuotationStatus::Aceptada, $quote->status);
        $this->assertNotNull($quote->accepted_at);
        $this->assertDatabaseHas('service_contracts', [
            'service_quotation_id' => $quote->id,
            'accepted_version' => 1,
        ]);
    }

    public function test_company_user_cannot_see_draft_offer_and_cannot_accept_before_issue(): void
    {
        $request = $this->classifiedRequest();
        $this->activateCompany($this->admin, $this->company);
        $draft = app(CreateQuotationFromServiceRequest::class)->handle($request, $this->admin);

        $this->activateCompany($this->user, $this->company);

        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('cotizaciones.show', $draft))
            ->assertNotFound();
    }

    public function test_print_view_is_accessible_to_client_and_does_not_show_internal_cost_panel(): void
    {
        $quote = $this->issuedQuotation();

        $this->activateCompany($this->user, $this->company);

        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('cotizaciones.imprimir', $quote))
            ->assertOk()
            ->assertSee('Propuesta técnica y económica')
            ->assertDontSee('USO INTERNO')
            ->assertDontSee('Costo total')
            ->assertDontSee('Margen sobre venta');
    }
}
