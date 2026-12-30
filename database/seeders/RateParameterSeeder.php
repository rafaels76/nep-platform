<?php

namespace Database\Seeders;

use App\Models\RateParameter;
use Illuminate\Database\Seeder;

class RateParameterSeeder extends Seeder
{
    public const VERSION = 'F4-Control045-Rev11';

    public function run(): void
    {
        $source = 'F4 Control 045 §4 / Generador de ofertas OP03 Control 002';

        $rows = [
            [
                'code' => 'junior',
                'label' => 'Junior',
                'honorario_usd_hh' => 11,
                'tarifa_usd_hh' => 28,
                'percentage' => null,
            ],
            [
                'code' => 'intermedio',
                'label' => 'Intermedio',
                'honorario_usd_hh' => 16,
                'tarifa_usd_hh' => 40,
                'percentage' => null,
            ],
            [
                'code' => 'senior',
                'label' => 'Senior',
                'honorario_usd_hh' => 24,
                'tarifa_usd_hh' => 58,
                'percentage' => null,
            ],
            [
                'code' => 'critico',
                'label' => 'Crítico',
                'honorario_usd_hh' => 35,
                'tarifa_usd_hh' => 85,
                'percentage' => null,
            ],
            [
                'code' => 'coordinacion',
                'label' => 'Coordinación OP04/OP05',
                'honorario_usd_hh' => null,
                'tarifa_usd_hh' => null,
                'percentage' => 0.05,
            ],
            [
                'code' => 'otras_cargas',
                'label' => 'Otras cargas',
                'honorario_usd_hh' => null,
                'tarifa_usd_hh' => null,
                'percentage' => 0.02,
            ],
            [
                'code' => 'anticipo',
                'label' => 'Anticipo de referencia',
                'honorario_usd_hh' => null,
                'tarifa_usd_hh' => null,
                'percentage' => 0.50,
            ],
        ];

        foreach ($rows as $row) {
            RateParameter::query()->updateOrCreate(
                ['version' => self::VERSION, 'code' => $row['code']],
                [
                    'label' => $row['label'],
                    'honorario_usd_hh' => $row['honorario_usd_hh'],
                    'tarifa_usd_hh' => $row['tarifa_usd_hh'],
                    'percentage' => $row['percentage'],
                    'currency' => 'USD',
                    'source' => $source,
                    'status' => 'referencia',
                    'effective_from' => null,
                    'effective_until' => null,
                    'notes' => 'Valores de referencia F4 Control 045; requieren validación de Administración/Dirección antes de emitir ofertas vinculantes.',
                ]
            );
        }
    }
}
