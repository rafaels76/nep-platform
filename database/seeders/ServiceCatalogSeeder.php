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
        $this->seedEnvironmentalServices();
        $this->seedOccupationalHealthServices();
        $this->seedIntegratedManagementServices();
        $this->seedNorms();
        $this->seedEnvironmentalNorms();
        $this->seedOccupationalHealthNorms();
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
                    ['code' => '01-02', 'name' => 'Gestión Ambiental', 'available' => true],
                    ['code' => '01-03', 'name' => 'Seguridad y Salud en el Trabajo', 'available' => true],
                    ['code' => '01-04', 'name' => 'Sistemas Integrados de Gestión', 'available' => true],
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

    private function seedEnvironmentalServices(): void
    {
        $module = ServiceModule::where('code', '01-02')->firstOrFail();

        $services = [
            'A' => [
                ['A01', 'Diagnóstico ISO 14001 completo o parcial', 'Diagnóstico del sistema de gestión ambiental completo o limitado a un alcance acordado.'],
                ['A02', 'Diagnóstico de aspectos e impactos y cumplimiento ambiental', 'Revisión de aspectos e impactos y del cumplimiento de requisitos ambientales aplicables.'],
                ['A03', 'Estudios y evaluación inicial ambiental', 'Estudios y evaluación inicial de la situación ambiental de la organización.'],
            ],
            'B' => [
                ['B01', 'Diseño e implementación SGA', 'Diseño y puesta en marcha de un sistema de gestión ambiental.'],
                ['B02', 'Manual Ambiental cuando se contrate', 'Elaboración del manual ambiental cuando se contrate como entregable.'],
                ['B03', 'Política, objetivos, planes/programas de gestión ambiental', 'Definición de política, objetivos y planes o programas de gestión ambiental.'],
                ['B04', 'Procedimientos, instrucciones, matrices y formatos ambientales', 'Procedimientos, instructivos, matrices y formatos para operar el SGA.'],
            ],
            'C' => [
                ['C01', 'Identificación y evaluación de aspectos e impactos', 'Identificación y evaluación de aspectos e impactos ambientales.'],
                ['C02', 'Estudios de impacto ambiental según alcance y requisitos legales', 'Estudios de impacto ambiental según alcance y requisitos legales aplicables.'],
                ['C03', 'Planes de manejo y control ambiental', 'Planes de manejo y control ambiental para la operación.'],
                ['C04', 'Gestión de residuos, emisiones, efluentes, monitoreo y medición', 'Gestión de residuos, emisiones, efluentes, monitoreo y medición ambiental.'],
                ['C05', 'Planes de emergencia ambiental; obligaciones y permisos', 'Planes de emergencia ambiental y gestión de obligaciones y permisos.'],
            ],
            'D' => [
                ['D01', 'Auditorías SGA y evaluación de cumplimiento', 'Auditorías del SGA y evaluación del cumplimiento ambiental.'],
                ['D02', 'Indicadores de desempeño ambiental', 'Definición y seguimiento de indicadores de desempeño ambiental.'],
                ['D03', 'Hallazgos, acciones correctivas y mejora continua', 'Gestión de hallazgos, acciones correctivas y mejora continua ambiental.'],
            ],
            'E' => [
                ['E01', 'Consultoría, capacitación y actualización ambiental', 'Consultoría, capacitación y actualización en gestión ambiental.'],
                ['E02', 'Estudios y servicios técnicos ambientales especializados', 'Estudios y servicios técnicos ambientales especializados.'],
                ['E03', 'Apoyo a preparación para certificación ISO 14001', 'Acompañamiento para la preparación hacia la certificación ISO 14001.'],
            ],
        ];

        $this->seedModuleServices($module, $services);
    }

    private function seedOccupationalHealthServices(): void
    {
        $module = ServiceModule::where('code', '01-03')->firstOrFail();

        $services = [
            'A' => [
                ['A01', 'Diagnóstico ISO 45001 completo o parcial', 'Diagnóstico del sistema de gestión de seguridad y salud en el trabajo completo o limitado a un alcance acordado.'],
                ['A02', 'Evaluación de condiciones SST y brechas', 'Evaluación de condiciones de SST y brechas frente a requisitos aplicables.'],
                ['A03', 'Diagnóstico de peligros y riesgos por actividad', 'Diagnóstico de peligros y riesgos asociado a las actividades de la organización.'],
            ],
            'B' => [
                ['B01', 'Diseño e implementación SGSST', 'Diseño y puesta en marcha de un sistema de gestión de seguridad y salud en el trabajo.'],
                ['B02', 'Manual SST cuando se contrate', 'Elaboración del manual SST cuando se contrate como entregable.'],
                ['B03', 'Políticas, planes, programas de prevención y emergencias', 'Definición de políticas, planes, programas de prevención y respuesta ante emergencias.'],
                ['B04', 'Procedimientos, instrucciones, matrices y formatos SST', 'Procedimientos, instructivos, matrices y formatos para operar el SGSST.'],
            ],
            'C' => [
                ['C01', 'Identificación de peligros y evaluación de riesgos SST', 'Identificación de peligros y evaluación de riesgos de seguridad y salud en el trabajo.'],
                ['C02', 'Inspecciones, investigación de incidentes y acciones preventivas', 'Inspecciones, investigación de incidentes y definición de acciones preventivas.'],
                ['C03', 'Higiene industrial: agentes físicos, químicos, biológicos y ergonomía', 'Gestión de higiene industrial para agentes físicos, químicos, biológicos y ergonómicos.'],
                ['C04', 'Programas de salud ocupacional, vigilancia preventiva y servicios médicos coordinados por habilitados', 'Programas de salud ocupacional y vigilancia preventiva, con servicios médicos coordinados por prestadores habilitados.'],
                ['C05', 'Consulta y participación de trabajadores; emergencias y cumplimiento', 'Consulta y participación de trabajadores, preparación ante emergencias y gestión de cumplimiento SST.'],
            ],
            'D' => [
                ['D01', 'Auditorías SST, indicadores y evaluación de cumplimiento', 'Auditorías SST, indicadores y evaluación del cumplimiento aplicable.'],
                ['D02', 'No conformidades, incidentes, acciones correctivas, eficacia', 'Gestión de no conformidades, incidentes, acciones correctivas y verificación de eficacia.'],
                ['D03', 'Revisión por la Dirección y mejora SST', 'Revisión por la Dirección y seguimiento de la mejora del SGSST.'],
            ],
            'E' => [
                ['E01', 'Asesoría y formación en seguridad, higiene y salud ocupacional', 'Asesoría y formación en seguridad, higiene y salud ocupacional.'],
                ['E02', 'Mantenimiento/actualización del SGSST', 'Mantenimiento y actualización del sistema de gestión SST.'],
                ['E03', 'Coordinación de prestadores médicos preventivos habilitados', 'Coordinación de prestadores médicos preventivos habilitados según el alcance contratado.'],
                ['E04', 'Apoyo a preparación para certificación ISO 45001', 'Acompañamiento para la preparación hacia la certificación ISO 45001.'],
            ],
        ];

        $this->seedModuleServices($module, $services);
    }

    private function seedIntegratedManagementServices(): void
    {
        $module = ServiceModule::where('code', '01-04')->firstOrFail();

        $services = [
            'A' => [
                ['A01', 'Diagnóstico conjunto de dos o más sistemas', 'Diagnóstico conjunto de dos o más sistemas de gestión (calidad, ambiente, SST u otros aplicables).'],
                ['A02', 'Evaluación de brechas, integración de requisitos y madurez', 'Evaluación de brechas, integración de requisitos normativos y nivel de madurez del sistema integrado.'],
            ],
            'B' => [
                ['B01', 'Diseño e implementación SIG completo o parcial', 'Diseño e implementación de un Sistema Integrado de Gestión completo o parcial según el alcance acordado.'],
                ['B02', 'Manual SIG y políticas/objetivos integrados cuando se contraten', 'Elaboración de manual SIG y políticas/objetivos integrados cuando se contraten como entregables.'],
                ['B03', 'Planes, procesos, procedimientos y matrices consolidados', 'Definición de planes, procesos, procedimientos y matrices consolidadas para operar el SIG.'],
                ['B04', 'Integración de sistemas existentes con conservación de evidencias particulares', 'Integración de sistemas existentes conservando evidencias y controles particulares de cada disciplina.'],
            ],
            'C' => [
                ['C01', 'Controles, planes y registros integrados por especialidad', 'Controles, planes y registros integrados que consideran las especialidades aplicables.'],
                ['C02', 'Gestión común de obligaciones, riesgos y programas compatibles', 'Gestión común de obligaciones, riesgos y programas compatibles entre sistemas.'],
                ['C03', 'Operación simultánea de controles propios de cada norma sin perder especialización', 'Operación coordinada de controles propios de cada norma, manteniendo la especialización técnica.'],
            ],
            'D' => [
                ['D01', 'Auditorías integradas y programas de auditoría multiespecialidad', 'Auditorías integradas y programas de auditoría multiespecialidad.'],
                ['D02', 'Indicadores, revisiones por Dirección, NC y mejora integrada', 'Seguimiento de indicadores, revisiones por la Dirección, no conformidades y mejora integrada.'],
                ['D03', 'Seguimiento de hallazgos normativos múltiples y evidencia cruzada', 'Seguimiento de hallazgos de múltiples normas y gestión de evidencia cruzada.'],
            ],
            'E' => [
                ['E01', 'Consultoría, formación y mantenimiento de SIG', 'Consultoría, formación y mantenimiento del Sistema Integrado de Gestión.'],
                ['E02', 'Actualización e integración de nuevos requisitos o normas', 'Actualización e integración de nuevos requisitos o normas al SIG.'],
                ['E03', 'Apoyo a certificaciones integradas y otros servicios relacionados', 'Acompañamiento para certificaciones integradas y otros servicios relacionados con el SIG.'],
            ],
        ];

        $this->seedModuleServices($module, $services);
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

        $this->seedModuleServices($module, $services);
    }

    private function seedModuleServices(ServiceModule $module, array $services): void
    {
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

    private function seedEnvironmentalNorms(): void
    {
        $norms = [
            [
                'code' => 'ISO 14001',
                'name' => 'Sistemas de gestión ambiental — Requisitos con orientación para su uso',
                'editions' => [
                    [
                        'label' => 'ISO 14001:2015',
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


    private function seedOccupationalHealthNorms(): void
    {
        $norms = [
            [
                'code' => 'ISO 45001',
                'name' => 'Sistemas de gestión de la seguridad y salud en el trabajo — Requisitos con orientación para su uso',
                'editions' => [
                    [
                        'label' => 'ISO 45001:2018',
                        'year' => 2018,
                        'clauses' => [
                            ['4', 'Contexto de la organización'],
                            ['5', 'Liderazgo y participación de los trabajadores'],
                            ['6', 'Planificación'],
                            ['7', 'Apoyo'],
                            ['8', 'Operación'],
                            ['9', 'Evaluación del desempeño'],
                            ['10', 'Mejora'],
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
                ['parcial', 'Parcial'],
                ['estudio_control', 'Estudio o control específico'],
                ['seguridad_industrial', 'Seguridad industrial'],
                ['higiene_salud_ocupacional', 'Higiene o salud ocupacional'],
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
