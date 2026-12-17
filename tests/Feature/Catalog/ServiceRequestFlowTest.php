<?php

namespace Tests\Feature\Catalog;

use App\Enums\ServiceRequestStatus;
use App\Livewire\Catalog\Show;
use App\Models\Norm;
use App\Models\OperationalCase;
use App\Models\ServiceFamily;
use App\Models\ServiceModule;
use App\Models\ServiceOffering;
use App\Models\ServiceRequest;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesCompanyContext;
use Tests\TestCase;

class ServiceRequestFlowTest extends TestCase
{
    use CreatesCompanyContext, RefreshDatabase;

    private \App\Models\Company $company;

    private \App\Models\User $user;

    private ServiceFamily $family;

    private ServiceModule $module;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ServiceCatalogSeeder::class);

        $this->company = $this->provisionCompany('Empresa Alfa');
        $this->user = $this->companyUser($this->company);
        $this->module = ServiceModule::where('code', '01-01')->firstOrFail();
        $this->family = $this->module->family;

        $this->activateCompany($this->user, $this->company);
    }

    public function test_guest_cannot_view_catalog(): void
    {
        $this->get('/catalogo')->assertRedirect('/login');
        $this->get(route('catalogo.show', ['family' => '01', 'module' => '01-01']))
            ->assertRedirect('/login');
    }

    public function test_catalog_lists_five_families_and_eight_modules_with_family_01_available(): void
    {
        $this->assertSame(5, ServiceFamily::count());
        $this->assertSame(8, ServiceModule::count());
        $this->assertSame(4, ServiceModule::where('is_available', true)->count());

        $response = $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get('/catalogo');

        $response->assertOk()
            ->assertSee('Catálogo de servicios')
            ->assertSee('Sistemas de Gestión, Normas y Cumplimiento')
            ->assertSee('Gestión de Calidad')
            ->assertSee('Gestión Ambiental')
            ->assertSee('Seguridad y Salud en el Trabajo')
            ->assertSee('Sistemas Integrados de Gestión')
            ->assertSee('01-01')
            ->assertSee('01-02')
            ->assertSee('01-03')
            ->assertSee('01-04')
            ->assertSee('05-01')
            ->assertSee('Próximamente');
    }

    public function test_unavailable_module_returns_not_found(): void
    {
        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('catalogo.show', ['family' => '02', 'module' => '02-01']))
            ->assertNotFound();
    }

    public function test_navigating_and_reviewing_does_not_create_records(): void
    {
        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get('/catalogo')
            ->assertOk();

        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('catalogo.show', ['family' => $this->family->code, 'module' => $this->module->code]))
            ->assertOk();

        $offering = ServiceOffering::where('code', '01-01-A-A01')->firstOrFail();

        Livewire::actingAs($this->user)
            ->test(Show::class, ['family' => $this->family, 'module' => $this->module])
            ->set('freeText', 'Necesitamos revisar nuestro sistema de calidad.')
            ->set('selected', [$offering->id])
            ->call('review')
            ->assertSet('step', 'review')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('service_requests', 0);
        $this->assertDatabaseCount('service_request_selections', 0);
        $this->assertDatabaseCount('operational_cases', 0);
    }

    public function test_free_text_request_can_be_submitted_without_services(): void
    {
        Livewire::actingAs($this->user)
            ->test(Show::class, ['family' => $this->family, 'module' => $this->module])
            ->set('freeText', 'Queremos ordenar la documentación de calidad y prepararnos para una auditoría.')
            ->call('review')
            ->assertSet('step', 'review')
            ->call('submit')
            ->assertHasNoErrors();

        $request = ServiceRequest::firstOrFail();

        $this->assertSame('Queremos ordenar la documentación de calidad y prepararnos para una auditoría.', $request->free_text);
        $this->assertSame(ServiceRequestStatus::Recibido, $request->status);
        $this->assertCount(0, $request->selections);
        $this->assertSame('01-01', $request->snapshot['module']['code']);
        $this->assertSame($this->company->id, $request->company_id);
        $this->assertSame($this->user->id, $request->created_by);
        $this->assertDatabaseCount('operational_cases', 0);
    }

    public function test_selected_services_and_filters_are_snapshotted(): void
    {
        $offeringA = ServiceOffering::where('code', '01-01-A-A01')->firstOrFail();
        $offeringB = ServiceOffering::where('code', '01-01-B-B01')->firstOrFail();

        $norm = Norm::where('code', 'ISO 9001')->firstOrFail();
        $edition = $norm->editions()->where('label', 'ISO 9001:2015')->firstOrFail();
        $clause = $edition->clauses()->where('code', '8')->firstOrFail();

        Livewire::actingAs($this->user)
            ->test(Show::class, ['family' => $this->family, 'module' => $this->module])
            ->set('freeText', 'Queremos un diagnóstico y el diseño del sistema.')
            ->set('selected', [$offeringA->id, $offeringB->id])
            ->set('details', [$offeringA->id => 'Enfocado en la cláusula 8'])
            ->set('scope', 'componente')
            ->set('normId', $norm->id)
            ->set('editionId', $edition->id)
            ->set('clauseId', $clause->id)
            ->set('assistanceType', 'auditoria')
            ->set('documentClass', 'informe')
            ->call('review')
            ->assertSet('step', 'review')
            ->assertHasNoErrors()
            ->call('submit')
            ->assertHasNoErrors();

        $request = ServiceRequest::with('selections')->firstOrFail();

        $this->assertSame(2, $request->selections->count());

        $this->assertSame('componente', $request->filters['scope']);
        $this->assertSame('ISO 9001', $request->filters['norm']['code']);
        $this->assertSame('ISO 9001:2015', $request->filters['edition']['label']);
        $this->assertSame('8', $request->filters['clause']['code']);
        $this->assertSame('auditoria', $request->filters['assistance_type']);
        $this->assertSame('informe', $request->filters['document_class']);

        $selectionA = $request->selections->firstWhere('service_code', '01-01-A-A01');

        $this->assertNotNull($selectionA);
        $this->assertSame('A', $selectionA->component_code);
        $this->assertSame('01-01', $selectionA->module_code);
        $this->assertSame('componente', $selectionA->scope);
        $this->assertSame('ISO 9001', $selectionA->norm_code);
        $this->assertSame('ISO 9001:2015', $selectionA->edition_label);
        $this->assertSame('8', $selectionA->clause_code);
        $this->assertSame('auditoria', $selectionA->assistance_type);
        $this->assertSame('informe', $selectionA->document_class);
        $this->assertSame('Enfocado en la cláusula 8', $selectionA->details);

        $this->assertSame('A', $selectionA->snapshot['component']['code']);
        $this->assertSame('ISO 9001', $selectionA->snapshot['filters']['norm']['code']);
        $this->assertSame('Enfocado en la cláusula 8', $selectionA->snapshot['details']);
    }

    public function test_cancel_creates_no_record(): void
    {
        $offering = ServiceOffering::where('code', '01-01-A-A01')->firstOrFail();

        Livewire::actingAs($this->user)
            ->test(Show::class, ['family' => $this->family, 'module' => $this->module])
            ->set('freeText', 'Solicitud que será cancelada.')
            ->set('selected', [$offering->id])
            ->call('review')
            ->call('cancel')
            ->assertSet('step', 'selection')
            ->assertSet('freeText', '')
            ->assertSet('selected', [])
            ->assertHasNoErrors();

        $this->assertDatabaseCount('service_requests', 0);
        $this->assertDatabaseCount('service_request_selections', 0);
        $this->assertDatabaseCount('operational_cases', 0);
    }

    public function test_attachment_is_stored_and_downloadable(): void
    {
        Storage::fake('local');

        Livewire::actingAs($this->user)
            ->test(Show::class, ['family' => $this->family, 'module' => $this->module])
            ->set('freeText', 'Adjuntamos el alcance preliminar.')
            ->set('attachments', [UploadedFile::fake()->create('alcance.pdf', 120, 'application/pdf')])
            ->call('submit')
            ->assertHasNoErrors();

        $request = ServiceRequest::firstOrFail();
        $attachment = $request->attachments()->firstOrFail();

        $this->assertSame('alcance.pdf', $attachment->original_name);
        Storage::disk('local')->assertExists($attachment->path);

        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('solicitudes.adjuntos', [
                'serviceRequest' => $request,
                'attachment' => $attachment,
            ]))
            ->assertOk()
            ->assertDownload('alcance.pdf');
    }

    public function test_attachment_extension_is_validated(): void
    {
        Livewire::actingAs($this->user)
            ->test(Show::class, ['family' => $this->family, 'module' => $this->module])
            ->set('freeText', 'Adjunto no permitido.')
            ->set('attachments', [UploadedFile::fake()->create('script.exe', 10)])
            ->call('submit')
            ->assertHasErrors(['attachments.0']);

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_company_isolation_on_request_detail_and_attachments(): void
    {
        $otherCompany = $this->provisionCompany('Empresa Beta');
        $otherUser = $this->companyUser($otherCompany);

        $request = $this->submitRequest($otherUser, $otherCompany, $this->module, [
            'free_text' => 'Solicitud privada de la empresa Beta.',
        ]);

        Storage::fake('local');
        Storage::disk('local')->put('service-requests/'.$request->id.'/privado.pdf', 'contenido');
        $attachment = $request->attachments()->create([
            'uploaded_by' => $otherUser->id,
            'original_name' => 'privado.pdf',
            'path' => 'service-requests/'.$request->id.'/privado.pdf',
            'mime_type' => 'application/pdf',
            'size' => 9,
        ]);

        $this->activateCompany($this->user, $this->company);

        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('solicitudes.show', $request))
            ->assertForbidden();

        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('solicitudes.adjuntos', [
                'serviceRequest' => $request,
                'attachment' => $attachment,
            ]))
            ->assertNotFound();
    }

    public function test_request_index_only_lists_requests_from_active_company(): void
    {
        $otherCompany = $this->provisionCompany('Empresa Beta');
        $otherUser = $this->companyUser($otherCompany);

        $ownRequest = $this->submitRequest($this->user, $this->company, $this->module, [
            'free_text' => 'Solicitud propia de Alfa.',
        ]);
        $foreignRequest = $this->submitRequest($otherUser, $otherCompany, $this->module, [
            'free_text' => 'Solicitud ajena de Beta.',
        ]);

        $this->activateCompany($this->user, $this->company);

        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('solicitudes.index'))
            ->assertOk()
            ->assertSee($ownRequest->reference)
            ->assertDontSee($foreignRequest->reference);
    }

    public function test_submitting_with_neither_text_nor_services_is_rejected(): void
    {
        Livewire::actingAs($this->user)
            ->test(Show::class, ['family' => $this->family, 'module' => $this->module])
            ->call('review')
            ->assertHasErrors(['freeText']);

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_environmental_module_can_be_submitted_with_service_and_norm(): void
    {
        $environmentModule = ServiceModule::where('code', '01-02')->firstOrFail();
        $environmentFamily = $environmentModule->family;
        $offering = ServiceOffering::where('code', '01-02-A-A01')->firstOrFail();
        $norm = Norm::where('code', 'ISO 14001')->firstOrFail();
        $edition = $norm->editions()->where('label', 'ISO 14001:2015')->firstOrFail();
        $clause = $edition->clauses()->where('code', '6')->firstOrFail();

        Livewire::actingAs($this->user)
            ->test(Show::class, ['family' => $environmentFamily, 'module' => $environmentModule])
            ->set('freeText', 'Necesitamos un diagnóstico ambiental inicial.')
            ->set('selected', [$offering->id])
            ->set('details', [$offering->id => 'Enfocado en planificación ambiental'])
            ->set('normId', $norm->id)
            ->set('editionId', $edition->id)
            ->set('clauseId', $clause->id)
            ->set('scope', 'componente')
            ->set('assistanceType', 'consultoria')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $request = ServiceRequest::with('selections')->firstOrFail();

        $this->assertSame('01-02', $request->snapshot['module']['code']);
        $this->assertSame('Gestión Ambiental', $request->snapshot['module']['name']);
        $this->assertSame('ISO 14001', $request->snapshot['filters']['norm']['code']);
        $this->assertSame('ISO 14001:2015', $request->snapshot['filters']['edition']['label']);
        $this->assertSame('6', $request->snapshot['filters']['clause']['code']);
        $this->assertSame('01-02-A-A01', $request->selections->first()->service_code);
        $this->assertSame('Enfocado en planificación ambiental', $request->selections->first()->details);
        $this->assertDatabaseCount('operational_cases', 0);
    }

    public function test_sst_module_can_be_submitted_with_service_and_norm(): void
    {
        $sstModule = ServiceModule::where('code', '01-03')->firstOrFail();
        $sstFamily = $sstModule->family;
        $offering = ServiceOffering::where('code', '01-03-A-A01')->firstOrFail();
        $norm = Norm::where('code', 'ISO 45001')->firstOrFail();
        $edition = $norm->editions()->where('label', 'ISO 45001:2018')->firstOrFail();
        $clause = $edition->clauses()->where('code', '6')->firstOrFail();

        Livewire::actingAs($this->user)
            ->test(Show::class, ['family' => $sstFamily, 'module' => $sstModule])
            ->set('freeText', 'Necesitamos diagnóstico SST y evaluación de riesgos.')
            ->set('selected', [$offering->id])
            ->set('details', [$offering->id => 'Enfocado en planificación SST'])
            ->set('normId', $norm->id)
            ->set('editionId', $edition->id)
            ->set('clauseId', $clause->id)
            ->set('scope', 'componente')
            ->set('assistanceType', 'consultoria')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $request = ServiceRequest::with('selections')->firstOrFail();

        $this->assertSame('01-03', $request->snapshot['module']['code']);
        $this->assertSame('Seguridad y Salud en el Trabajo', $request->snapshot['module']['name']);
        $this->assertSame('ISO 45001', $request->snapshot['filters']['norm']['code']);
        $this->assertSame('ISO 45001:2018', $request->snapshot['filters']['edition']['label']);
        $this->assertSame('6', $request->snapshot['filters']['clause']['code']);
        $this->assertSame('01-03-A-A01', $request->selections->first()->service_code);
        $this->assertSame('Enfocado en planificación SST', $request->selections->first()->details);
        $this->assertDatabaseCount('operational_cases', 0);
    }

    public function test_integrated_module_can_be_submitted_with_service_and_norm(): void
    {
        $integratedModule = ServiceModule::where('code', '01-04')->firstOrFail();
        $integratedFamily = $integratedModule->family;
        $offering = ServiceOffering::where('code', '01-04-A-A01')->firstOrFail();
        $norm = Norm::where('code', 'ISO 9001')->firstOrFail();
        $edition = $norm->editions()->where('label', 'ISO 9001:2015')->firstOrFail();
        $clause = $edition->clauses()->where('code', '6')->firstOrFail();

        Livewire::actingAs($this->user)
            ->test(Show::class, ['family' => $integratedFamily, 'module' => $integratedModule])
            ->set('freeText', 'Necesitamos integrar calidad, ambiente y SST en un solo sistema.')
            ->set('selected', [$offering->id])
            ->set('details', [$offering->id => 'Alcance inicial para diagnóstico conjunto'])
            ->set('normId', $norm->id)
            ->set('editionId', $edition->id)
            ->set('clauseId', $clause->id)
            ->set('scope', 'sistema_completo')
            ->set('assistanceType', 'consultoria')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $request = ServiceRequest::with('selections')->firstOrFail();

        $this->assertSame('01-04', $request->snapshot['module']['code']);
        $this->assertSame('Sistemas Integrados de Gestión', $request->snapshot['module']['name']);
        $this->assertSame('ISO 9001', $request->snapshot['filters']['norm']['code']);
        $this->assertSame('ISO 9001:2015', $request->snapshot['filters']['edition']['label']);
        $this->assertSame('6', $request->snapshot['filters']['clause']['code']);
        $this->assertSame('01-04-A-A01', $request->selections->first()->service_code);
        $this->assertSame('Alcance inicial para diagnóstico conjunto', $request->selections->first()->details);
        $this->assertDatabaseCount('operational_cases', 0);
    }
}
