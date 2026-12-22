<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class DemoUserSeeder extends Seeder
{
    private string $passwordHash;

    public function run(): void
    {
        // Seed mínimo: sin usuarios demo adicionales.
    }

    private function makeUser(string $name, string $email, string $type, bool $disabled = false): User
    {
        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->forceFill([
                'name' => $name,
                'password' => $this->passwordHash,
                'type' => $type,
                'status' => $disabled ? 'disabled' : 'active',
                'email_verified_at' => now(),
            ])->save();
        }

        return $user;
    }

    private function attach(User $user, Company $company, string $role): void
    {
        $user->companies()->syncWithoutDetaching([$company->id => ['role' => $role]]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $user->assignRole($role);
    }
}