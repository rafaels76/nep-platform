<?php

namespace Database\Seeders;

use App\Models\CatalogOption;
use App\Models\Norm;
use App\Models\NormClause;
use App\Models\NormEdition;
use App\Models\ServiceComponent;
use App\Models\ServiceFamily;
use App\Models\ServiceModule;
use App\Models\ServiceOffering;
use Illuminate\Database\Seeder;

class ServiceCatalogSeeder extends Seeder
{
    private const COMPONENTS = [
        'A' => [
            'name' => 'Diagnóstico y Evaluación',
            'description' => 'Diagnóstico inicial, evaluación de brechas y determinación de alcance.',
        ],
        'B' => [
            'name' => 'Diseño, Desarrollo e Implementación',
            'description' => 'Diseño, actualización o implementación de sistemas, documentos y controles.',
        ],
        'C' => [
            'name' => 'Gestión y Control Operacional',
            'description' => 'Planes, controles, inspecciones, verificaciones y registros de operación.',
        ],
        'D' => [
            'name' => 'Auditorías, Desempeño y Mejora',
            'description' => 'Auditorías, indicadores, hallazgos, acciones correctivas y revisión por la Dirección.',
        ],
        'E' => [
            'name' => 'Consultoría, Capacitación, Mantenimiento y Servicios Especializados',
            'description' => 'Asesoría, formación, mantenimiento del sistema y servicios especializados.',
        ],
    ];

    public function run(): void
    {
        $this->seedFamiliesAndModules();
        $this->seedQualityServices();
        $this->seedNorms();
        $this->seedCatalogOptions();
    }

    private function seedFamiliesAndModules(): void
    {
        $families = [
            [
                'code' => '01',
                'name' => 'Sistemas de Gestión, Normas y Cumplimiento',
                'description' => 'Sistemas, normas, cumplimiento y asistencia especializada.',
                'modules' => [
                    ['code' => '01-01', 'name' => 'Gestión de Calidad', 'available' => true],
                    ['code' => '01-02', 'name' => 'Gestión Ambiental', 'available' => false],
                    ['code' => '01-03', 'name' => 'Seguridad y Salud en el Trabajo', 'available' => false],
                    ['code' => '01-04', 'name' => 'Sistemas Integrados de Gestión', 'available' => false],
                ],
            ],
            [
                'code' => '02',
                'name' => 'Ingeniería y Servicios Técnicos',
                'description' => 'Ingeniería, evaluación, soporte y desarrollo digital.',
                'modules' => [
                    ['code' => '02-01', 'name' => 'Ingeniería y Soluciones Tecnológicas', 'available' => false],
                ],
            ],
            [
                'code' => '03',
                'name' => 'Procura y Cadena de Suministro',
                'description' => 'Procura nacional e internacional y suministro profesional asistido.',
                'modules' => [
                    ['code' => '03-01', 'name' => 'Procura', 'available' => false],
                ],
            ],
            [
                'code' => '04',
                'name' => 'Gerencia de Proyectos y Asistencia a la Construcción',
                'description' => 'PMT, estimaciones, licitaciones, inspección y apoyo constructivo.',
                'modules' => [
                    ['code' => '04-01', 'name' => 'Gerencia y Asistencia', 'available' => false],
                ],
            ],
            [
                'code' => '05',
                'name' => 'Comisionado, Puesta en Marcha y Entrega',
                'description' => 'Completación, pruebas, arranque, estabilización y entrega.',
                'modules' => [
                    ['code' => '05-01', 'name' => 'Comisionado y Entrega', 'available' => false],
                ],
            ],
        ];

        foreach ($families as $familyOrder => $familyData) {
            $family = ServiceFamily::firstOrCreate(
                ['code' => $familyData['code']],
                [
                    'name' => $familyData['name'],
                    'description' => $familyData['description'],
                    'sort_order' => $familyOrder + 1,
                    'is_available' => true,
                ]
            );

            foreach ($familyData['modules'] as $moduleOrder => $moduleData) {
                $module = ServiceModule::firstOrCreate(
                    ['code' => $moduleData['code']],
                    [
                        'service_family_id' => $family->id,
                        'name' => $moduleData['name'],
                        'description' => null,
                        'sort_order' => $moduleOrder + 1,
                        'is_available' => false,
                    ]
                );

                if ($moduleData['available']) {
                    $module->update(['is_available' => true]);
                }

                foreach (self::COMPONENTS as $code => $component) {
                    ServiceComponent::firstOrCreate(
                        ['service_module_id' => $module->id, 'code' => $code],
                        [
                            'name' => $component['name'],
                            'description' => $component['description'],
                            'sort_order' => array_search($code, array_keys(self::COMPONENTS), true) + 1,
                        ]
                    );
                }
            }
        }
    }

    private function seedQualityServices(): void
    {
        $module = ServiceModule::where('code', '01-01')->firstOrFail();

        $services = [
            'A' => [
                ['A01', 'Diagnóstico ISO 9001 completo o por cláusula', 'Diagnóstico del sistema de gestión de la calidad completo o limitado a una cláusula de ISO 9001.'],
                ['A02', 'Evaluación de brechas de calidad', 'Comparación del estado actual frente a los requisitos de calidad aplicables.'],
                ['A03', 'Diagnóstico de procesos y cumplimiento del cliente', 'Revisión de procesos, controles y cumplimiento de las obligaciones del cliente.'],
            ],
            'B' => [
                ['B01', 'Diseño e implementación SGC', 'Diseño y puesta en marcha de un sistema de gestión de la calidad.'],
                ['B02', 'Manual de Calidad cuando se contrate', 'Elaboración del manual de calidad cuando se contrate como entregable.'],
                ['B03', 'Políticas, objetivos, planes de calidad y procedimientos', 'Definición de políticas, objetivos, planes de calidad y procedimientos.'],
                ['B04', 'Procedimientos, instrucciones, formatos y matrices del SGC', 'Procedimientos, instructivos, formatos y matrices para operar el SGC.'],
            ],
            'C' => [
                ['C01', 'PQP y planes de inspección y ensayo (ITP)', 'Plan de calidad del producto o proyecto y planes de inspección y ensayo.'],
                ['C02', 'Inspecciones QA/QC y registros de resultados', 'Ejecución de inspecciones QA/QC y registro de resultados.'],
                ['C03', 'Control de productos/servicios y proveedores', 'Control de productos, servicios y proveedores según requisitos.'],
                ['C04', 'Documentación técnica QA/QC, trazabilidad y dossiers', 'Documentación técnica, trazabilidad y dossiers de calidad.'],
            ],
            'D' => [
                ['D01', 'Auditorías internas o a proveedores', 'Auditorías internas o a proveedores con informe y hallazgos.'],
                ['D02', 'Indicadores, hallazgos, no conformidades y acciones correctivas', 'Indicadores, no conformidades y acciones correctivas.'],
                ['D03', 'Revisión por la Dirección y seguimiento de mejora', 'Revisión por la Dirección y seguimiento de la mejora.'],
            ],
            'E' => [
                ['E01', 'Consultoría y formación de calidad', 'Consultoría y formación para fortalecer competencias de calidad.'],
                ['E02', 'Mantenimiento, actualización y preparación para certificación', 'Mantenimiento, actualización y preparación para certificación.'],
                ['E03', 'Otros servicios especializados de calidad', 'Otros servicios especializados de calidad acordados con el cliente.'],
            ],
        ];

        foreach ($services as $componentCode => $componentServices) {
            $component = ServiceComponent::where('service_module_id', $module->id)
                ->where('code', $componentCode)
                ->firstOrFail();

            foreach ($componentServices as $index => [$code, $name, $description]) {
                ServiceOffering::firstOrCreate(
                    ['code' => $module->code.'-'.$componentCode.'-'.$code],
                    [
                        'service_module_id' => $module->id,
                        'service_component_id' => $component->id,
                        'name' => $name,
                        'description' => $description,
                        'sort_order' => $index + 1,
                        'is_available' => true,
                        'is_other' => false,
                    ]
                );
            }
        }

        $componentE = ServiceComponent::where('service_module_id', $module->id)
            ->where('code', 'E')
            ->firstOrFail();

        ServiceOffering::firstOrCreate(
            ['code' => $module->code.'-E-99'],
            [
                'service_module_id' => $module->id,
                'service_component_id' => $componentE->id,
                'name' => 'Otro / No estoy seguro',
                'description' => 'Describe tu necesidad y el equipo de NEP la clasificará contigo.',
                'sort_order' => 99,
                'is_available' => true,
                'is_other' => true,
            ]
        );
    }

    private function seedNorms(): void
    {
        $norms = [
            [
                'code' => 'ISO 9001',
                'name' => 'Sistemas de gestión de la calidad — Requisitos',
                'editions' => [
                    [
                        'label' => 'ISO 9001:2015',
                        'year' => 2015,
                        'clauses' => [
                            ['4', 'Contexto de la organización'],
                            ['5', 'Liderazgo'],
                            ['6', 'Planificación'],
                            ['7', 'Apoyo'],
                            ['8', 'Operación'],
                            ['9', 'Evaluación del desempeño'],
                            ['10', 'Mejora'],
                        ],
                    ],
                    [
                        'label' => 'ISO 9001:2008',
                        'year' => 2008,
                        'clauses' => [
                            ['4', 'Sistema de gestión de la calidad'],
                            ['5', 'Responsabilidad de la dirección'],
                            ['6', 'Gestión de los recursos'],
                            ['7', 'Realización del producto'],
                            ['8', 'Medición, análisis y mejora'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'ISO 9000',
                'name' => 'Fundamentos y vocabulario',
                'editions' => [
                    ['label' => 'ISO 9000:2015', 'year' => 2015, 'clauses' => []],
                ],
            ],
            [
                'code' => 'ISO 19011',
                'name' => 'Directrices para la auditoría de sistemas de gestión',
                'editions' => [
                    [
                        'label' => 'ISO 19011:2018',
                        'year' => 2018,
                        'clauses' => [
                            ['4', 'Principios de auditoría'],
                            ['5', 'Gestión de un programa de auditoría'],
                            ['6', 'Realización de la auditoría'],
                            ['7', 'Competencia y evaluación de auditores'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'ISO 10013',
                'name' => 'Directrices para sistemas de gestión de la calidad documentados',
                'editions' => [
                    [
                        'label' => 'ISO 10013:2021',
                        'year' => 2021,
                        'clauses' => [
                            ['4', 'Información documentada'],
                            ['5', 'Sistema de gestión de la calidad documentado'],
                            ['6', 'Documentación de procesos'],
                            ['7', 'Documentación de evidencias'],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($norms as $normData) {
            $norm = Norm::firstOrCreate(
                ['code' => $normData['code']],
                ['name' => $normData['name'], 'is_active' => true]
            );

            foreach ($normData['editions'] as $editionData) {
                $edition = NormEdition::firstOrCreate(
                    ['norm_id' => $norm->id, 'label' => $editionData['label']],
                    ['year' => $editionData['year'], 'is_active' => true]
                );

                foreach ($editionData['clauses'] as $index => [$code, $title]) {
                    NormClause::firstOrCreate(
                        ['norm_edition_id' => $edition->id, 'code' => $code],
                        ['title' => $title, 'sort_order' => $index + 1]
                    );
                }
            }
        }
    }

    private function seedCatalogOptions(): void
    {
        $options = [
            'alcance' => [
                ['sistema_completo', 'Sistema completo'],
                ['componente', 'Componente específico'],
                ['documento', 'Documento individual'],
                ['clausula', 'Cláusula o sección normativa'],
                ['servicio_puntual', 'Servicio técnico puntual'],
                ['por_definir', 'Por definir'],
            ],
            'tipo_asistencia' => [
                ['consultoria', 'Consultoría y asesoría'],
                ['auditoria', 'Auditoría'],
                ['formacion', 'Formación y capacitación'],
                ['inspeccion', 'Inspección y verificación'],
                ['documental', 'Desarrollo documental'],
                ['otro', 'Otro'],
                ['por_definir', 'Por definir'],
            ],
            'clase_documento' => [
                ['manual', 'Manual'],
                ['politica', 'Política'],
                ['procedimiento', 'Procedimiento'],
                ['instructivo', 'Instructivo'],
                ['formato', 'Formato o registro'],
                ['matriz', 'Matriz'],
                ['plan', 'Plan'],
                ['informe', 'Informe'],
                ['otro', 'Otro'],
                ['por_definir', 'Por definir'],
            ],
        ];

        foreach ($options as $type => $typeOptions) {
            foreach ($typeOptions as $index => [$code, $label]) {
                CatalogOption::firstOrCreate(
                    ['type' => $type, 'code' => $code],
                    [
                        'label' => $label,
                        'sort_order' => $index + 1,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
