<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);

        $company = Company::where('tax_id', 'TEST-0001')->firstOrFail();

        // Administrador (acceso global)
        $admin = User::firstOrCreate(
            ['email' => 'admin@nep.test'],
            [
                'name' => 'Admin NEP',
                'password' => Hash::make('password123'),
                'type' => 'ecosystem_admin',
                'email_verified_at' => now(),
            ]
        );
        $admin->companies()->syncWithoutDetaching([$company->id => ['role' => 'owner']]);
        $registrar->setPermissionsTeamId(0);
        $admin->unsetRelation('roles')->unsetRelation('permissions');
        $admin->assignRole('admin');

        // Administradores por defecto
        $defaultAdmins = [
            ['name' => 'Fernando Petit', 'email' => 'fernandopetitster@gmail.com'],
            ['name' => 'Rafael Sanchez', 'email' => 'rafaels76@gmail.com'],
            ['name' => 'Jonathan Dudamel', 'email' => 'jonathandudamel@gmail.com'],
        ];

        foreach ($defaultAdmins as $defaultAdmin) {
            $user = User::firstOrCreate(
                ['email' => $defaultAdmin['email']],
                [
                    'name' => $defaultAdmin['name'],
                    'password' => Hash::make('password123'),
                    'type' => 'ecosystem_admin',
                    'email_verified_at' => now(),
                ]
            );

            $user->companies()->syncWithoutDetaching([$company->id => ['role' => 'owner']]);
            $registrar->setPermissionsTeamId(0);
            $user->unsetRelation('roles')->unsetRelation('permissions');
            $user->assignRole('admin');
        }

        // Usuario de la empresa de prueba
        $empresaUser = User::firstOrCreate(
            ['email' => 'empresa@nep.test'],
            [
                'name' => 'Usuario Empresa Demo',
                'password' => Hash::make('password123'),
                'type' => 'company_user',
                'email_verified_at' => now(),
            ]
        );
        $empresaUser->companies()->syncWithoutDetaching([$company->id => ['role' => 'empresa']]);
        $registrar->setPermissionsTeamId($company->id);
        $empresaUser->unsetRelation('roles')->unsetRelation('permissions');
        $empresaUser->assignRole('empresa');

        // Único freelancer de prueba
        $freelancer = User::firstOrCreate(
            ['email' => 'freelancer@nep.test'],
            [
                'name' => 'Freelancer Demo',
                'password' => Hash::make('password123'),
                'type' => 'specialist',
                'email_verified_at' => now(),
            ]
        );
        $freelancer->companies()->syncWithoutDetaching([$company->id => ['role' => 'freelancer']]);
        $registrar->setPermissionsTeamId($company->id);
        $freelancer->unsetRelation('roles')->unsetRelation('permissions');
        $freelancer->assignRole('freelancer');
    }
}