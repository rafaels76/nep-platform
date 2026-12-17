<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Catalog\Index as AdminCatalogIndex;
use App\Livewire\Admin\Catalog\OfferingForm;
use App\Models\ServiceComponent;
use App\Models\ServiceModule;
use App\Models\ServiceOffering;
use App\Models\User;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCompanyContext;
use Tests\TestCase;

class CatalogAdministrationTest extends TestCase
{
    use CreatesCompanyContext, RefreshDatabase;

    private \App\Models\Company $company;

    private \App\Models\User $user;

    private \App\Models\User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ServiceCatalogSeeder::class);

        $this->company = $this->provisionCompany('Empresa Alfa');
        $this->user = $this->companyUser($this->company);
        $this->admin = $this->adminUser();

        $this->activateCompany($this->user, $this->company);
    }

    public function test_company_user_cannot_access_catalog_administration(): void
    {
        $this->actingAs($this->user)
            ->withSession($this->sessionFor($this->company))
            ->get(route('admin.catalogo.index'))
            ->assertForbidden();
    }

    public function test_admin_can_see_catalog_administration(): void
    {
        $this->activateCompany($this->admin, $this->company);

        $this->actingAs($this->admin)
            ->withSession($this->sessionFor($this->company))
            ->get(route('admin.catalogo.index'))
            ->assertOk()
            ->assertSee('01-01')
            ->assertSee('Gestión de Calidad');
    }

    public function test_admin_can_toggle_family_module_and_offering_availability(): void
    {
        $this->activateCompany($this->admin, $this->company);

        $family = ServiceModule::where('code', '02-01')->firstOrFail()->family;
        $module = ServiceModule::where('code', '02-01')->firstOrFail();
        $offering = ServiceOffering::where('code', '01-01-A-A01')->firstOrFail();

        $component = Livewire::actingAs($this->admin)->test(AdminCatalogIndex::class);

        $familyWasAvailable = $family->is_available;
        $component->call('toggleFamily', $family->id);
        $this->assertSame(! $familyWasAvailable, $family->fresh()->is_available);

        $moduleWasAvailable = $module->is_available;
        $component->call('toggleModule', $module->id);
        $this->assertSame(! $moduleWasAvailable, $module->fresh()->is_available);

        $offeringWasAvailable = $offering->is_available;
        $component->call('toggleOffering', $offering->id);
        $this->assertSame(! $offeringWasAvailable, $offering->fresh()->is_available);
    }

    public function test_admin_can_create_a_new_offering(): void
    {
        $this->activateCompany($this->admin, $this->company);

        $module = ServiceModule::where('code', '01-01')->firstOrFail();
        $component = ServiceComponent::where('service_module_id', $module->id)->where('code', 'A')->firstOrFail();

        Livewire::actingAs($this->admin)
            ->test(OfferingForm::class)
            ->set('moduleId', $module->id)
            ->set('componentId', $component->id)
            ->set('code', '01-01-A-99')
            ->set('name', 'Servicio de prueba')
            ->set('description', 'Descripción de prueba.')
            ->set('sortOrder', 50)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('service_offerings', [
            'code' => '01-01-A-99',
            'name' => 'Servicio de prueba',
            'service_module_id' => $module->id,
            'service_component_id' => $component->id,
            'is_available' => true,
        ]);
    }

    public function test_user_without_catalog_permission_cannot_view_the_catalog(): void
    {
        $unaffiliated = User::factory()->create(['type' => 'company_user']);

        $this->actingAs($unaffiliated)
            ->get('/catalogo')
            ->assertForbidden();
    }
}
