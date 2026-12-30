<?php

use App\Models\Company;
use App\Services\CompanyRoleProvisioner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $registrar = app(PermissionRegistrar::class);
        $originalTeamId = $registrar->getPermissionsTeamId();

        foreach (CompanyRoleProvisioner::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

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

        if (Schema::hasTable('companies')) {
            Company::all()->each(fn (Company $company) => app(CompanyRoleProvisioner::class)->provision($company, resync: true));
        }

        $registrar->setPermissionsTeamId($originalTeamId);
        $registrar->forgetCachedPermissions();
    }

    public function down(): void
    {
        // No se eliminan permisos ni roles globales para no romper asignaciones existentes.
    }
};
