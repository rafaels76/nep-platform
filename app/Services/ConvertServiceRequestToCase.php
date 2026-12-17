<?php

namespace App\Services;

use App\Enums\ServiceRequestStatus;
use App\Models\OperationalCase;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Orchestration\Interaction;
use App\Orchestration\OrchestrationEngine;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConvertServiceRequestToCase
{
    public function __construct(private readonly OrchestrationEngine $engine)
    {
    }

    /**
     * Conversión explícita y manual desde la cola de OP04. Es el único punto
     * donde una solicitud confirmada se transforma en Caso Operacional.
     */
    public function handle(
        ServiceRequest $serviceRequest,
        User $admin,
        ?string $title = null,
        ?string $description = null
    ): OperationalCase {
        if (! $admin->can('solicitudes.gestionar')) {
            throw new AuthorizationException('No tienes permiso para convertir solicitudes.');
        }

        $case = DB::transaction(function () use ($serviceRequest, $admin, $title, $description) {
            /** @var ServiceRequest $request */
            $request = ServiceRequest::query()
                ->whereKey($serviceRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $request->canBeConverted()) {
                throw ValidationException::withMessages([
                    'conversion' => $request->isConverted()
                        ? 'Esta solicitud ya fue convertida en Caso Operacional.'
                        : 'Una solicitud descartada no puede convertirse en caso.',
                ]);
            }

            $request->load(['selections', 'company', 'creator']);

            $cleanTitle = $this->nullableTrim($title) ?: $request->title;
            $cleanDescription = $this->nullableTrim($description) ?: $request->free_text;

            $case = $this->engine->handle(new Interaction(
                companyId: $request->company_id,
                userId: $admin->id,
                title: Str::limit($cleanTitle, 250, ''),
                description: $this->buildDescription($request, $cleanDescription),
                type: $this->caseType($request),
                channel: 'catalogo_web',
                metadata: $this->metadata($request),
            ));

            $request->update([
                'status' => ServiceRequestStatus::Convertido,
                'converted_case_id' => $case->id,
                'converted_at' => now(),
                'reviewed_by' => $admin->id,
                'reviewed_at' => $request->reviewed_at ?? now(),
                'status_reason' => null,
            ]);

            activity('service_request')
                ->performedOn($request)
                ->causedBy($admin)
                ->withProperties([
                    'decision' => 'solicitud_convertida',
                    'case_id' => $case->id,
                    'reference' => $request->reference,
                ])
                ->log('Solicitud convertida en Caso Operacional');

            return $case;
        });

        return $case;
    }

    protected function caseType(ServiceRequest $request): string
    {
        return match (data_get($request->snapshot, 'module.code')) {
            '01-02' => 'ambiental',
            '01-03' => 'sst',
            '01-04' => 'integrado',
            default => 'calidad',
        };
    }

    protected function buildDescription(ServiceRequest $request, ?string $description): string
    {
        $parts = [];

        if ($description) {
            $parts[] = $description;
        }

        $parts[] = 'Origen: solicitud '.$request->reference.' enviada desde el catálogo de servicios.';

        if ($request->selections->isNotEmpty()) {
            $parts[] = 'Servicios solicitados: '
                .$request->selections->pluck('service_name')->implode('; ').'.';
        }

        $norm = data_get($request->filters, 'norm.code');
        $edition = data_get($request->filters, 'edition.label');
        $clause = data_get($request->filters, 'clause.code');

        if ($norm || $edition || $clause) {
            $parts[] = 'Referencia normativa: '.collect([$norm, $edition, $clause])->filter()->implode(' · ').'.';
        }

        return implode("\n\n", $parts);
    }

    protected function metadata(ServiceRequest $request): array
    {
        $filters = $request->filters ?? [];

        return [
            'service_request_id' => $request->id,
            'service_request_reference' => $request->reference,
            'source' => 'catalogo_web',
            'family' => $request->snapshot['family'] ?? null,
            'module' => $request->snapshot['module'] ?? null,
            'scope' => $filters['scope'] ?? null,
            'scope_label' => $filters['scope_label'] ?? null,
            'norm' => $filters['norm'] ?? null,
            'edition' => $filters['edition'] ?? null,
            'clause' => $filters['clause'] ?? null,
            'assistance_type' => $filters['assistance_type'] ?? null,
            'assistance_type_label' => $filters['assistance_type_label'] ?? null,
            'document_class' => $filters['document_class'] ?? null,
            'document_class_label' => $filters['document_class_label'] ?? null,
            'selections' => $request->selections->map(fn ($selection) => [
                'offering_id' => $selection->service_offering_id,
                'family_code' => $selection->family_code,
                'module_code' => $selection->module_code,
                'component_code' => $selection->component_code,
                'service_code' => $selection->service_code,
                'service_name' => $selection->service_name,
                'details' => $selection->details,
            ])->all(),
            'requester' => [
                'id' => $request->creator?->id,
                'name' => $request->creator?->name,
                'email' => $request->creator?->email,
            ],
            'submitted_at' => $request->created_at?->toIso8601String(),
        ];
    }

    protected function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
