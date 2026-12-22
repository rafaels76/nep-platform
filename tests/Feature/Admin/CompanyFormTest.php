<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Companies\Form;
use App\Models\Company;
use App\Models\Country;
use App\Models\CountryState;
use Database\Seeders\GeoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCompanyContext;
use Tests\TestCase;

class CompanyFormTest extends TestCase
{
    use CreatesCompanyContext, RefreshDatabase;

    public function test_edit_company_loads_existing_data(): void
    {
        $this->seed(GeoSeeder::class);
        $ve = Country::where('iso2', 'VE')->firstOrFail();
        $miranda = CountryState::where('country_id', $ve->id)->where('name', 'Miranda')->firstOrFail();

        $company = $this->provisionCompany('Empresa X');
        $admin = $this->adminUser();
        $company->update([
            'legal_name' => 'Empresa X CA',
            'tax_id' => 'J-999',
            'address' => 'Calle 1',
            'city' => 'Los Teques',
            'country_id' => $ve->id,
            'country_state_id' => $miranda->id,
            'status' => 'active',
        ]);

        $html = Livewire::actingAs($admin)
            ->test(Form::class, ['company' => $company])
            ->assertSet('name', 'Empresa X')
            ->assertSet('legal_name', 'Empresa X CA')
            ->assertSet('tax_id', 'J-999')
            ->assertSet('address', 'Calle 1')
            ->assertSet('city', 'Los Teques')
            ->assertSet('country_id', $ve->id)
            ->assertSet('country_state_id', $miranda->id)
            ->assertSet('status', 'active')
            ->assertSee('Miranda')
            ->assertSee('Venezuela')
            ->html();

        // El componente debe envolver todo el formulario (un BOM al inicio del Blade
        // desplaza wire:id a otro elemento y deja los inputs sin hidratar en el navegador).
        $this->assertMatchesRegularExpression('/^<div[^>]*wire:id="[^"]+"/', $html);
    }

    public function test_edit_company_saves_location_changes(): void
    {
        $this->seed(GeoSeeder::class);
        $ve = Country::where('iso2', 'VE')->firstOrFail();
        $zulia = CountryState::where('country_id', $ve->id)->where('name', 'Zulia')->firstOrFail();

        $company = $this->provisionCompany('Empresa Y');
        $company->update(['tax_id' => 'J-998']);
        $admin = $this->adminUser();

        Livewire::actingAs($admin)
            ->test(Form::class, ['company' => $company])
            ->set('address', 'Av. 2')
            ->set('city', 'Maracaibo')
            ->set('country_state_id', $zulia->id)
            ->call('save')
            ->assertHasNoErrors();

        $company->refresh();
        $this->assertSame('Av. 2', $company->address);
        $this->assertSame('Maracaibo', $company->city);
        $this->assertSame($ve->id, $company->country_id);
        $this->assertSame($zulia->id, $company->country_state_id);
    }
}
