<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\CountryState;
use Illuminate\Database\Seeder;

class GeoSeeder extends Seeder
{
    public function run(): void
    {
        $venezuela = Country::firstOrCreate(
            ['iso2' => 'VE'],
            ['name' => 'Venezuela', 'is_active' => true]
        );

        $states = [
            'Amazonas',
            'Anzoátegui',
            'Apure',
            'Aragua',
            'Barinas',
            'Bolívar',
            'Carabobo',
            'Cojedes',
            'Delta Amacuro',
            'Distrito Capital',
            'Falcón',
            'Guárico',
            'La Guaira',
            'Lara',
            'Mérida',
            'Miranda',
            'Monagas',
            'Nueva Esparta',
            'Portuguesa',
            'Sucre',
            'Táchira',
            'Trujillo',
            'Yaracuy',
            'Zulia',
            'Dependencias Federales',
        ];

        foreach ($states as $index => $name) {
            CountryState::firstOrCreate(
                ['country_id' => $venezuela->id, 'name' => $name],
                ['sort_order' => $index + 1, 'is_active' => true]
            );
        }
    }
}
