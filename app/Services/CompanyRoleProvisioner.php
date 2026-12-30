<?php

namespace App\Services;

use App\Models\Company;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CompanyRoleProvisioner
{
    public const PERMISSIONS = [
        'dashboard.ver',
        'casos.ver',
        'casos.crear',
        'casos.gestionar',
        'empresas.ver',
        'empresas.gestionar',
        'especialistas.ver',
        'especialistas.gestionar',
        'catalogo.ver',
        'catalogo.gestionar',
        'solicitudes.crear',
        'solicitudes.ver',
        'solicitudes.gestionar',
        'cotizaciones.ver',
        'cotizaciones.crear',
        'cotizaciones.gestionar',
        'cotizaciones.aprobar',
        'cotizaciones.emitir',
        'cotizaciones.aceptar',
        'tarifas.ver',
        'tarifas.gestionar',
    ];

    public const ROLES = [
        'empresa' => [
            'dashboard.ver', 'casos.ver', 'casos.crear', 'casos.gestionar',
            'empresas.ver', 'especialistas.ver',
            'catalogo.ver', 'solicitudes.crear', 'solicitudes.ver',
            'cotizaciones.ver', 'cotizaciones.aceptar',
        ],
        'freelancer' => [
            'dashboard.ver', 'casos.ver', 'casos.gestionar', 'empresas.ver', 'catalogo.ver',
        ],
        'freelancer-senior' => [
            'dashboard.ver', 'casos.ver', 'casos.gestionar', 'empresas.ver',
            'especialistas.ver', 'catalogo.ver',
        ],
    ];

    /**
     * Garantiza que la empresa tenga sus roles.
     * Por defecto solo asigna permisos a los roles recién creados;
     * con $resync = true también sobrescribe los permisos de los existentes.
     */
    public function provision(Company $company, bool $resync = false): void
    {
        $registrar = app(PermissionRegistrar::class);
        $originalTeamId = $registrar->getPermissionsTeamId();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $registrar->setPermissionsTeamId($company->id);

        foreach (self::ROLES as $name => $permissions) {
            $role = Role::firstOrCreate(['name' => $name, 'team_id' => $company->id]);

            if ($role->wasRecentlyCreated || $resync) {
                $role->syncPermissions($permissions);
            }
        }

        $registrar->setPermissionsTeamId($originalTeamId);
        $registrar->forgetCachedPermissions();
    }
}