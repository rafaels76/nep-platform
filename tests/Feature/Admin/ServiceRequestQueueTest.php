<?php

namespace Tests\Feature\Admin;

use App\Enums\ServiceRequestStatus;
use App\Livewire\Admin\Requests\Index as AdminRequestsIndex;
use App\Livewire\Admin\Requests\Show as AdminRequestsShow;
use App\Models\OperationalCase;
use App\Models\ServiceModule;
use App\Models\ServiceRequest;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCompanyContext;
use Tests\TestCase;

class ServiceRequestQueueTest extends TestCase
{
    use CreatesCompanyContext, RefreshDatabase;

    private \App\Models\Company $company;

    private \App\Models\User $user;

    private \App\Models\User $admin;

    private ServiceModule $module;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ServiceCatalogSeeder::class);

        $this->company = $this->provisionCompany('Empresa Alfa');
        $this->user = $this->companyUser($this->company);
        $this->admin = $this->adminUser();
        $this->module = ServiceModule::where('code', '01-01')->firstOrFail();

        $this->activateCompany($this->user, $this->company);
    }

    public function test_company_user_cannot_access_the_op04_queue(): void
    {
        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('admin.solicitudes.index'))
            ->assertForbidden();
    }

    public function test_admin_can_see_the_queue_and_advance_statuses(): void
    {
        $request = $this->submitRequest($this->user, $this->company, $this->module, [
            'free_text' => 'Solicitud para revisión de OP04.',
        ]);

        $this->activateCompany($this->admin, $this->company);

        $this->actingAs($this->admin)
            ->withSession($this->sessionFor($this->company))
            ->get(route('admin.solicitudes.index'))
            ->assertOk()
            ->assertSee($request->reference)
            ->assertSee('Empresa Alfa');

        $component = Livewire::actingAs($this->admin)
            ->test(AdminRequestsShow::class, ['serviceRequest' => $request]);

        $component->call('markUnderReview')->assertHasNoErrors();
        $this->assertSame(ServiceRequestStatus::EnRevision, $request->fresh()->status);
        $this->assertSame($this->admin->id, $request->fresh()->reviewed_by);

        $component->call('classify')->assertHasNoErrors();
        $this->assertSame(ServiceRequestStatus::Clasificado, $request->fresh()->status);

        $this->assertDatabaseCount('operational_cases', 0);
    }

    public function test_discarding_requires_a_reason_and_creates_no_case(): void
    {
        $request = $this->submitRequest($this->user, $this->company, $this->module, [
            'free_text' => 'Solicitud que será descartada.',
        ]);

        $this->activateCompany($this->admin, $this->company);

        $component = Livewire::actingAs($this->admin)
            ->test(AdminRequestsShow::class, ['serviceRequest' => $request]);

        $component->call('discard')->assertHasErrors(['reason']);
        $this->assertSame(ServiceRequestStatus::Recibido, $request->fresh()->status);

        $component->set('reason', 'Solicitud duplicada de otra empresa.')
            ->call('discard')
            ->assertHasNoErrors();

        $request->refresh();

        $this->assertSame(ServiceRequestStatus::Descartado, $request->status);
        $this->assertSame('Solicitud duplicada de otra empresa.', $request->status_reason);
        $this->assertDatabaseCount('operational_cases', 0);
    }

    public function test_conversion_creates_exactly_one_operational_case(): void
    {
        $request = $this->submitRequest($this->user, $this->company, $this->module, [
            'free_text' => 'Necesitamos implementar un sistema de gestión de calidad.',
        ]);

        $this->activateCompany($this->admin, $this->company);

        Livewire::actingAs($this->admin)
            ->test(AdminRequestsShow::class, ['serviceRequest' => $request])
            ->set('conversionTitle', 'Implementación del SGC')
            ->set('conversionDescription', 'Alcance acordado con el cliente.')
            ->call('convert')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('operational_cases', 1);

        $case = OperationalCase::firstOrFail();
        $request->refresh();

        $this->assertSame('calidad', $case->type);
        $this->assertSame($this->company->id, $case->company_id);
        $this->assertSame($this->admin->id, $case->created_by);
        $this->assertSame($case->id, $request->converted_case_id);
        $this->assertSame(ServiceRequestStatus::Convertido, $request->status);
        $this->assertNotNull($request->converted_at);

        $this->assertSame($request->id, $case->metadata['service_request_id']);
        $this->assertSame($request->reference, $case->metadata['service_request_reference']);
        $this->assertSame('01-01', $case->metadata['module']['code']);
        $this->assertSame('catalogo_web', $case->metadata['source']);
        $this->assertSame($this->user->id, $case->metadata['requester']['id']);
    }

    public function test_converting_a_request_activates_the_request_company_for_the_admin(): void
    {
        $otherCompany = $this->provisionCompany('Empresa Beta');
        $otherUser = $this->companyUser($otherCompany);
        $request = $this->submitRequest($otherUser, $otherCompany, $this->module, [
            'free_text' => 'Solicitud de la Empresa Beta.',
        ]);

        // El administrador tiene activa otra empresa al momento de convertir.
        $this->activateCompany($this->admin, $this->company);

        Livewire::actingAs($this->admin)
            ->test(AdminRequestsShow::class, ['serviceRequest' => $request])
            ->call('convert')
            ->assertHasNoErrors();

        $case = OperationalCase::firstOrFail();

        $this->assertSame($otherCompany->id, session('active_company_id'));
        $this->assertSame($otherCompany->id, $case->company_id);

        $this->actingAs($this->admin)
            ->withSession(['active_company_id' => $otherCompany->id])
            ->get(route('casos.show', $case))
            ->assertOk()
            ->assertSee($case->title);

        $this->actingAs($this->admin)
            ->withSession(['active_company_id' => $otherCompany->id])
            ->get(route('casos.index'))
            ->assertOk()
            ->assertSee($case->title);
    }

    public function test_environmental_request_is_converted_with_environmental_case_type(): void
    {
        $environmentModule = ServiceModule::where('code', '01-02')->firstOrFail();
        $request = $this->submitRequest($this->user, $this->company, $environmentModule, [
            'free_text' => 'Necesitamos un diagnóstico ambiental inicial.',
        ]);

        $this->activateCompany($this->admin, $this->company);

        Livewire::actingAs($this->admin)
            ->test(AdminRequestsShow::class, ['serviceRequest' => $request])
            ->call('convert')
            ->assertHasNoErrors();

        $case = OperationalCase::firstOrFail();

        $this->assertSame('ambiental', $case->type);
        $this->assertSame('01-02', $case->metadata['module']['code']);
    }

    public function test_sst_request_is_converted_with_sst_case_type(): void
    {
        $sstModule = ServiceModule::where('code', '01-03')->firstOrFail();
        $request = $this->submitRequest($this->user, $this->company, $sstModule, [
            'free_text' => 'Necesitamos implementar un SGSST.',
        ]);

        $this->activateCompany($this->admin, $this->company);

        Livewire::actingAs($this->admin)
            ->test(AdminRequestsShow::class, ['serviceRequest' => $request])
            ->call('convert')
            ->assertHasNoErrors();

        $case = OperationalCase::firstOrFail();

        $this->assertSame('sst', $case->type);
        $this->assertSame('01-03', $case->metadata['module']['code']);
    }

    public function test_integrated_request_is_converted_with_integrated_case_type(): void
    {
        $integratedModule = ServiceModule::where('code', '01-04')->firstOrFail();
        $request = $this->submitRequest($this->user, $this->company, $integratedModule, [
            'free_text' => 'Necesitamos integrar calidad, ambiente y SST en un SIG.',
        ]);

        $this->activateCompany($this->admin, $this->company);

        Livewire::actingAs($this->admin)
            ->test(AdminRequestsShow::class, ['serviceRequest' => $request])
            ->call('convert')
            ->assertHasNoErrors();

        $case = OperationalCase::firstOrFail();

        $this->assertSame('integrado', $case->type);
        $this->assertSame('01-04', $case->metadata['module']['code']);
    }

    public function test_a_request_cannot_be_converted_twice(): void
    {
        $request = $this->submitRequest($this->user, $this->company, $this->module, [
            'free_text' => 'Solicitud convertible una sola vez.',
        ]);

        $this->activateCompany($this->admin, $this->company);

        Livewire::actingAs($this->admin)
            ->test(AdminRequestsShow::class, ['serviceRequest' => $request])
            ->set('conversionTitle', 'Caso único')
            ->call('convert')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('operational_cases', 1);

        Livewire::actingAs($this->admin)
            ->test(AdminRequestsShow::class, ['serviceRequest' => $request->fresh()])
            ->set('conversionTitle', 'Caso duplicado')
            ->call('convert')
            ->assertHasErrors(['conversion']);

        $this->assertDatabaseCount('operational_cases', 1);
    }

    public function test_a_company_user_cannot_convert_a_request(): void
    {
        $request = $this->submitRequest($this->user, $this->company, $this->module, [
            'free_text' => 'Solicitud de empresa que no debe convertirse.',
        ]);

        $this->activateCompany($this->user, $this->company);

        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('admin.solicitudes.show', $request))
            ->assertForbidden();

        $this->assertDatabaseCount('operational_cases', 0);
    }
}
