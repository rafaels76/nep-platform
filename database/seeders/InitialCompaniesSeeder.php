<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Country;
use App\Models\CountryState;
use App\Services\CompanyRoleProvisioner;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Carga las empresas iniciales desde database/data/empresas.csv.
 * Columnas: ID;Empresa;Estado (Venezuela); cuarta columna ignorada.
 * Idempotente: usa el código de la columna ID como clave de unicidad.
 */
class InitialCompaniesSeeder extends Seeder
{
    public function run(): void
    {
        $venezuela = Country::where('iso2', 'VE')->firstOrFail();
        $states = CountryState::where('country_id', $venezuela->id)->pluck('id', 'name');
        $provisioner = app(CompanyRoleProvisioner::class);

        $handle = fopen(database_path('data/empresas.csv'), 'r');
        if ($handle === false) {
            throw new RuntimeException('No se pudo abrir database/data/empresas.csv');
        }

        try {
            while (($row = fgetcsv($handle, 0, ';')) !== false) {
                $code = trim($row[0] ?? '');
                $name = trim($row[1] ?? '');
                $stateName = trim($row[2] ?? '');

                if ($code === '' || $code === 'ID' || $name === '') {
                    continue;
                }

                if (! $states->has($stateName)) {
                    throw new RuntimeException("Estado desconocido para Venezuela: {$stateName} ({$code})");
                }

                $company = Company::firstOrCreate(
                    ['code' => $code],
                    [
                        'name' => $name,
                        'status' => 'active',
                        'country_id' => $venezuela->id,
                        'country_state_id' => $states->get($stateName),
                        'metadata' => ['seed' => true],
                    ]
                );

                if ($company->country_state_id === null) {
                    $company->update([
                        'country_id' => $venezuela->id,
                        'country_state_id' => $states->get($stateName),
                    ]);
                }

                $provisioner->provision($company);
            }
        } finally {
            fclose($handle);
        }
    }
}
