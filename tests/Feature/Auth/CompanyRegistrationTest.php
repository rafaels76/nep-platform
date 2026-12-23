<?php

namespace Tests\Feature\Auth;

use App\Models\Company;
use App\Models\User;
use App\Services\CompanyRoleProvisioner;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CompanyRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_registration_screen_is_available(): void
    {
        $this->get('/registro-empresa')
            ->assertOk()
            ->assertSeeVolt('pages.auth.register-company')
            ->assertSee('Registro de empresa')
            ->assertSee('Usuario principal');
    }

    public function test_company_register_route_is_registered(): void
    {
        $this->assertTrue(Route::has('register.company'));
    }

    public function test_authenticated_users_are_redirected_away_from_company_registration(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/registro-empresa')
            ->assertRedirect();
    }

    public function test_company_and_owner_account_are_created_and_linked(): void
    {
        Event::fake([Registered::class]);

        Volt::test('pages.auth.register-company')
            ->set('company_name', 'Acme Industrial')
            ->set('legal_name', 'Acme Industrial, C.A.')
            ->set('tax_id', 'J-12345678-9')
            ->set('name', 'Ana Dueña')
            ->set('email', 'ana@acme.test')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice', absolute: false));

        $this->assertAuthenticated();

        $user = User::where('email', 'ana@acme.test')->firstOrFail();
        $company = Company::where('tax_id', 'J-12345678-9')->firstOrFail();

        $this->assertSame('Acme Industrial', $company->name);
        $this->assertSame('Acme Industrial, C.A.', $company->legal_name);
        $this->assertSame('active', $company->status);

        $this->assertSame('company_user', $user->type);
        $this->assertSame('active', $user->status);
        $this->assertNull($user->email_verified_at);

        $this->assertDatabaseHas('company_user', [
            'user_id' => $user->id,
            'company_id' => $company->id,
            'role' => 'empresa',
        ]);

        $this->assertSame($company->id, session('active_company_id'));

        $registrar = app(PermissionRegistrar::class);
        $original = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($company->id);
        $this->assertTrue($user->hasRole('empresa'));
        $registrar->setPermissionsTeamId($original);

        Event::assertDispatched(Registered::class);
    }

    public function test_company_roles_are_provisioned_like_the_internal_form(): void
    {
        Volt::test('pages.auth.register-company')
            ->set('company_name', 'Servicios Norte')
            ->set('tax_id', 'J-99999999-0')
            ->set('name', 'Carlos Norte')
            ->set('email', 'carlos@norte.test')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasNoErrors();

        $company = Company::where('tax_id', 'J-99999999-0')->firstOrFail();

        $roles = $company->id ? \Spatie\Permission\Models\Role::where('team_id', $company->id)->pluck('name')->sort()->values()->all() : [];

        $this->assertSame(array_keys(CompanyRoleProvisioner::ROLES), $roles);
    }

    public function test_company_registration_requires_required_fields(): void
    {
        Volt::test('pages.auth.register-company')
            ->call('register')
            ->assertHasErrors(['company_name', 'tax_id', 'name', 'email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_company_registration_rejects_duplicate_tax_id_or_email(): void
    {
        Company::create(['name' => 'Existente', 'tax_id' => 'J-00000000-0', 'status' => 'active']);
        User::factory()->create(['email' => 'ya@existe.test']);

        Volt::test('pages.auth.register-company')
            ->set('company_name', 'Otra')
            ->set('tax_id', 'J-00000000-0')
            ->set('name', 'Persona')
            ->set('email', 'ya@existe.test')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasErrors(['tax_id', 'email']);

        $this->assertDatabaseCount('companies', 1);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_failed_company_registration_does_not_leave_partial_records(): void
    {
        User::factory()->create(['email' => 'duplicado@test.test']);

        Volt::test('pages.auth.register-company')
            ->set('company_name', 'Parcial SA')
            ->set('tax_id', 'J-77777777-7')
            ->set('name', 'Dueño')
            ->set('email', 'duplicado@test.test')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasErrors(['email']);

        $this->assertDatabaseMissing('companies', ['tax_id' => 'J-77777777-7']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_company_registration_honeypot_blocks_bot_submissions(): void
    {
        Event::fake([Registered::class]);

        Volt::test('pages.auth.register-company')
            ->set('company_name', 'Bot Corp')
            ->set('tax_id', 'J-11111111-1')
            ->set('name', 'Bot')
            ->set('email', 'botcorp@example.test')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('website', 'https://spam.test')
            ->call('register')
            ->assertRedirect(route('login', absolute: false));

        $this->assertGuest();
        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('users', 0);
        Event::assertNotDispatched(Registered::class);
    }
}
