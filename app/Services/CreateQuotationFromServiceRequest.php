<?php

namespace App\Services;

use App\Enums\QuotationRoute;
use App\Enums\QuotationStatus;
use App\Enums\ServiceRequestStatus;
use App\Models\RateParameter;
use App\Models\ServiceQuotation;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateQuotationFromServiceRequest
{
    public function __construct(private readonly QuotationCalculator $calculator) {}

    /**
     * Abre el expediente comercial OP03 a partir de una solicitud confirmada.
     * No crea caso, contrato ni compromiso de ejecución.
     */
    public function handle(ServiceRequest $serviceRequest, User $user, array $attributes = []): ServiceQuotation
    {
        if (! $user->can('cotizaciones.crear') && ! $user->can('cotizaciones.gestionar')) {
            throw new AuthorizationException('No tienes permiso para crear cotizaciones.');
        }

        return DB::transaction(function () use ($serviceRequest, $user, $attributes) {
            /** @var ServiceRequest $request */
            $request = ServiceRequest::query()
                ->with(['company', 'creator', 'selections'])
                ->whereKey($serviceRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($request->isConverted() || $request->status === ServiceRequestStatus::Descartado) {
                throw ValidationException::withMessages([
                    'quotation' => 'Una solicitud convertida o descartada no puede iniciar una cotización.',
                ]);
            }

            $latest = $request->quotations()->reorder()->orderByDesc('version')->first();

            if ($latest) {
                if ($latest->status->isActive()) {
                    return $latest->load([
                        'company',
                        'serviceRequest',
                        'professionalLines',
                        'costs',
                        'deliverables',
                        'milestones',
                        'approvals.user',
                        'acceptances.user',
                        'creator',
                        'approver',
                        'issuer',
                    ]);
                }

                throw ValidationException::withMessages([
                    'quotation' => 'Ya existe una cotización previa. Abre su detalle y crea una nueva versión.',
                ]);
            }

            $snapshot = $request->snapshot ?? [];
            $params = $this->parameters();

            $scopeLines = $request->selections->map(function ($selection) {
                $label = trim(($selection->service_code ? $selection->service_code.' · ' : '').$selection->service_name);
                $detail = trim((string) $selection->details);

                return '- '.$label.($detail !== '' ? ': '.$detail : '');
            })->implode("\n");

            $quotation = ServiceQuotation::create([
                'company_id' => $request->company_id,
                'service_request_id' => $request->id,
                'reference' => $this->nextReference(),
                'version' => 1,
                'status' => QuotationStatus::Borrador,
                'route' => QuotationRoute::tryFrom($attributes['route'] ?? '') ?? QuotationRoute::Directa,
                'title' => $request->title,
                'service_family_code' => data_get($snapshot, 'family.code'),
                'service_module_code' => data_get($snapshot, 'module.code'),
                'contact_name' => data_get($snapshot, 'requester.name', $request->creator?->name),
                'contact_role' => null,
                'contact_email' => data_get($snapshot, 'requester.email', $request->creator?->email),
                'contact_phone' => null,
                'need_objective' => $request->free_text,
                'scope' => $scopeLines !== '' ? $scopeLines : $request->free_text,
                'currency' => $params['currency'] ?? 'USD',
                'tax_rate' => 0,
                'advance_pct' => $params['anticipo'] ?? 0.5,
                'coordination_pct' => $params['coordinacion'] ?? 0.05,
                'other_charges_pct' => $params['otras_cargas'] ?? 0.02,
                'collection_term_days' => 30,
                'modality' => 'precio_fijo',
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $this->calculator->recalculate($quotation);

            if ($request->status !== ServiceRequestStatus::EnCotizacion
                && $request->status->canTransitionTo(ServiceRequestStatus::EnCotizacion)) {
                $request->update([
                    'status' => ServiceRequestStatus::EnCotizacion,
                    'reviewed_by' => $user->id,
                    'reviewed_at' => now(),
                    'status_reason' => null,
                ]);
            }

            activity('quotation')
                ->performedOn($quotation)
                ->causedBy($user)
                ->withProperties([
                    'reference' => $quotation->reference,
                    'version' => $quotation->version,
                    'service_request' => $request->reference,
                    'company_id' => $request->company_id,
                ])
                ->log('Cotización OP03 creada desde la solicitud');

            return $quotation->fresh()->load([
                'company',
                'serviceRequest',
                'professionalLines',
                'costs',
                'deliverables',
                'milestones',
                'approvals.user',
                'acceptances.user',
                'creator',
                'approver',
                'issuer',
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function parameters(): array
    {
        $rows = RateParameter::query()
            ->orderByDesc('created_at')
            ->get()
            ->unique('code')
            ->keyBy('code');

        $result = ['currency' => 'USD'];

        foreach (['junior', 'intermedio', 'senior', 'critico'] as $category) {
            $row = $rows->get($category);

            $result[$category] = [
                'honorario' => $row ? (float) $row->honorario_usd_hh : match ($category) {
                    'junior' => 11.0,
                    'intermedio' => 16.0,
                    'senior' => 24.0,
                    default => 35.0,
                },
                'tarifa' => $row ? (float) $row->tarifa_usd_hh : match ($category) {
                    'junior' => 28.0,
                    'intermedio' => 40.0,
                    'senior' => 58.0,
                    default => 85.0,
                },
            ];
        }

        $result['coordinacion'] = (float) ($rows->get('coordinacion')?->percentage ?? 0.05);
        $result['otras_cargas'] = (float) ($rows->get('otras_cargas')?->percentage ?? 0.02);
        $result['anticipo'] = (float) ($rows->get('anticipo')?->percentage ?? 0.5);
        $result['currency'] = $rows->get('junior')?->currency ?? 'USD';

        return $result;
    }

    protected function nextReference(): string
    {
        do {
            $reference = 'COT-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (ServiceQuotation::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }
}
