<?php

namespace Tests\Concerns;

use App\Models\Company;
use App\Models\ServiceModule;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\CompanyRoleProvisioner;
use App\Services\SubmitServiceRequest;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

trait CreatesCompanyContext
{
    protected function provisionCompany(string $name = 'Empresa de prueba', string $status = 'active'): Company
    {
        $company = Company::create(['name' => $name, 'status' => $status]);

        app(CompanyRoleProvisioner::class)->provision($company);

        return $company;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function companyUser(Company $company, string $role = 'empresa', array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->companies()->attach($company->id, ['role' => $role]);

        $this->assignRoleForTeam($user, $role, $company->id);

        return $user;
    }

    protected function adminUser(): User
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId(0);

        $role = Role::firstOrCreate(['name' => 'admin', 'team_id' => 0]);
        $role->syncPermissions(CompanyRoleProvisioner::PERMISSIONS);
        $registrar->forgetCachedPermissions();

        $user = User::factory()->create(['type' => 'ecosystem_admin']);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $user->assignRole($role);

        return $user;
    }

    protected function assignRoleForTeam(User $user, string $role, string|int|null $teamId): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($teamId);
        $registrar->forgetCachedPermissions();

        $user->unsetRelation('roles')->unsetRelation('permissions');
        $user->assignRole($role);
    }

    /**
     * Deja la empresa indicada como activa en sesión y en el contexto de permisos.
     */
    protected function activateCompany(User $user, Company $company): void
    {
        session(['active_company_id' => $company->id]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($company->id);
        $registrar->forgetCachedPermissions();

        $user->unsetRelation('roles')->unsetRelation('permissions');
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $selections
     */
    protected function submitRequest(
        User $user,
        Company $company,
        ServiceModule $module,
        array $data = [],
        array $selections = []
    ): ServiceRequest {
        $this->activateCompany($user, $company);

        return app(SubmitServiceRequest::class)->handle($user, $company, $module, array_merge([
            'free_text' => 'Solicitud de prueba para el módulo '.$module->code,
            'selections' => $selections,
        ], $data));
    }

    /**
     * @return array<string, string>
     */
    protected function sessionFor(Company $company): array
    {
        return ['active_company_id' => $company->id];
    }
}
