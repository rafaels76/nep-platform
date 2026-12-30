<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Services\CompanyRoleProvisioner;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $provisioner = app(CompanyRoleProvisioner::class);

        foreach (CompanyRoleProvisioner::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Roles globales internos (team_id = 0)
        $registrar->setPermissionsTeamId(0);

        $admin = Role::firstOrCreate(['name' => 'admin', 'team_id' => 0]);
        $admin->syncPermissions(CompanyRoleProvisioner::PERMISSIONS);

        $op03 = Role::firstOrCreate(['name' => 'op03', 'team_id' => 0]);
        $op03->syncPermissions([
            'dashboard.ver',
            'cotizaciones.ver',
            'cotizaciones.crear',
            'cotizaciones.gestionar',
            'cotizaciones.emitir',
            'tarifas.ver',
            'solicitudes.ver',
            'solicitudes.gestionar',
        ]);

        $direccion = Role::firstOrCreate(['name' => 'direccion', 'team_id' => 0]);
        $direccion->syncPermissions([
            'dashboard.ver',
            'cotizaciones.ver',
            'cotizaciones.aprobar',
            'cotizaciones.emitir',
            'tarifas.ver',
            'tarifas.gestionar',
        ]);

        // Roles por empresa, resincronizando permisos con la definición actual
        Company::all()->each(
            fn (Company $company) => $provisioner->provision($company, resync: true)
        );
    }
}