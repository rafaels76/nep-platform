<?php

namespace App\Services;

use App\Enums\QuotationStatus;
use App\Enums\ServiceRequestStatus;
use App\Models\QuotationAcceptance;
use App\Models\QuotationApproval;
use App\Models\ServiceContract;
use App\Models\ServiceQuotation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuotationWorkflow
{
    public function __construct(private readonly QuotationCalculator $calculator) {}

    public function submitForReview(ServiceQuotation $quotation, User $user): ServiceQuotation
    {
        $this->assertCan($user, 'cotizaciones.gestionar');

        return DB::transaction(function () use ($quotation, $user) {
            $quote = $this->lock($quotation);

            if ($quote->status !== QuotationStatus::Borrador || ! $quote->status->canTransitionTo(QuotationStatus::EnRevision)) {
                throw ValidationException::withMessages([
                    'quotation' => 'Solo una cotización en borrador puede enviarse a revisión.',
                ]);
            }

            $quote->update([
                'status' => QuotationStatus::EnRevision,
                'updated_by' => $user->id,
            ]);

            $this->log($quote, $user, 'Cotización OP03 enviada a revisión');

            return $this->fresh($quote);
        });
    }

    public function submitForApproval(ServiceQuotation $quotation, User $user): ServiceQuotation
    {
        $this->assertCan($user, 'cotizaciones.gestionar');

        return DB::transaction(function () use ($quotation, $user) {
            $quote = $this->lock($quotation);

            if (! in_array($quote->status, [QuotationStatus::Borrador, QuotationStatus::EnRevision], true)
                || ! $quote->status->canTransitionTo(QuotationStatus::PendienteAprobacion)) {
                throw ValidationException::withMessages([
                    'quotation' => 'La cotización no puede enviarse a aprobación desde su estado actual.',
                ]);
            }

            $quote->unsetRelation('professionalLines');
            $quote->unsetRelation('costs');
            $this->calculator->recalculate($quote, true);

            if ($quote->calculation_status !== 'ok') {
                throw ValidationException::withMessages([
                    'quotation' => $this->firstCalculationNote($quote) ?? 'Completa el costeo antes de enviar a aprobación.',
                ]);
            }

            if (trim((string) $quote->scope) === '') {
                throw ValidationException::withMessages([
                    'scope' => 'Define el alcance de la cotización antes de enviarla a aprobación.',
                ]);
            }

            $quote->update([
                'status' => QuotationStatus::PendienteAprobacion,
                'updated_by' => $user->id,
            ]);

            $this->log($quote, $user, 'Cotización OP03 enviada a aprobación interna');

            return $this->fresh($quote);
        });
    }

    /**
     * @param  array<string, mixed>  $checks
     */
    public function approve(
        ServiceQuotation $quotation,
        User $user,
        array $checks,
        string $authority,
        ?string $comments = null
    ): ServiceQuotation {
        $this->assertCan($user, 'cotizaciones.aprobar');

        return DB::transaction(function () use ($quotation, $user, $checks, $authority, $comments) {
            $quote = $this->lock($quotation);

            if ($quote->status !== QuotationStatus::PendienteAprobacion
                || ! $quote->status->canTransitionTo(QuotationStatus::Aprobada)) {
                throw ValidationException::withMessages([
                    'quotation' => 'Solo una cotización pendiente de aprobación puede aprobarse.',
                ]);
            }

            $quote->unsetRelation('professionalLines');
            $quote->unsetRelation('costs');
            $this->calculator->recalculate($quote, true);

            if ($quote->calculation_status !== 'ok') {
                throw ValidationException::withMessages([
                    'quotation' => $this->firstCalculationNote($quote) ?? 'La cotización tiene observaciones de cálculo.',
                ]);
            }

            $normalizedChecks = [];
            foreach (array_keys(ServiceQuotation::REQUIRED_CHECKS) as $key) {
                $normalizedChecks[$key] = (bool) ($checks[$key] ?? false);
            }

            if (in_array(false, $normalizedChecks, true)) {
                throw ValidationException::withMessages([
                    'checks' => 'Completa todos los controles de aprobación interna antes de aprobar.',
                ]);
            }

            $authority = trim($authority);
            if ($authority === '') {
                throw ValidationException::withMessages([
                    'approvalAuthority' => 'Indica la autoridad que aprueba (Dirección o delegado).',
                ]);
            }

            $quote->checks = $normalizedChecks;
            $quote->update([
                'status' => QuotationStatus::Aprobada,
                'checks' => $normalizedChecks,
                'approved_by' => $user->id,
                'approved_at' => now(),
                'updated_by' => $user->id,
                'snapshot' => $this->buildSnapshot($quote),
            ]);

            QuotationApproval::create([
                'quotation_id' => $quote->id,
                'user_id' => $user->id,
                'quotation_version' => $quote->version,
                'decision' => 'aprobada',
                'authority' => $authority,
                'comments' => $this->nullableTrim($comments),
                'checks' => $normalizedChecks,
                'decided_at' => now(),
            ]);

            $this->log($quote, $user, 'Cotización OP03 aprobada internamente', [
                'authority' => $authority,
            ]);

            return $this->fresh($quote);
        });
    }

    public function rejectApproval(
        ServiceQuotation $quotation,
        User $user,
        string $authority,
        string $comments
    ): ServiceQuotation {
        $this->assertCan($user, 'cotizaciones.aprobar');

        return DB::transaction(function () use ($quotation, $user, $authority, $comments) {
            $quote = $this->lock($quotation);

            if ($quote->status !== QuotationStatus::PendienteAprobacion) {
                throw ValidationException::withMessages([
                    'quotation' => 'Solo una cotización pendiente de aprobación puede devolverse.',
                ]);
            }

            $authority = trim($authority) ?: 'Dirección o delegado';
            $comments = trim($comments);

            if ($comments === '') {
                throw ValidationException::withMessages([
                    'approvalComments' => 'Indica el motivo de la devolución interna.',
                ]);
            }

            $quote->update([
                'status' => QuotationStatus::Borrador,
                'approved_by' => null,
                'approved_at' => null,
                'updated_by' => $user->id,
            ]);

            QuotationApproval::create([
                'quotation_id' => $quote->id,
                'user_id' => $user->id,
                'quotation_version' => $quote->version,
                'decision' => 'rechazada',
                'authority' => $authority,
                'comments' => $comments,
                'checks' => $quote->checks,
                'decided_at' => now(),
            ]);

            $this->log($quote, $user, 'Cotización OP03 devuelta por aprobación interna', [
                'comments' => $comments,
            ]);

            return $this->fresh($quote);
        });
    }

    public function issue(ServiceQuotation $quotation, User $user, string $validUntil): ServiceQuotation
    {
        $this->assertCan($user, 'cotizaciones.emitir');

        return DB::transaction(function () use ($quotation, $user, $validUntil) {
            $quote = $this->lock($quotation);

            if ($quote->status !== QuotationStatus::Aprobada
                || ! $quote->status->canTransitionTo(QuotationStatus::Emitida)) {
                throw ValidationException::withMessages([
                    'quotation' => 'Solo una cotización aprobada internamente puede emitirse al cliente.',
                ]);
            }

            if (! $quote->allChecksPassed()) {
                throw ValidationException::withMessages([
                    'quotation' => 'La cotización tiene controles de aprobación pendientes.',
                ]);
            }

            try {
                $validDate = Carbon::parse($validUntil)->startOfDay();
            } catch (\Throwable) {
                throw ValidationException::withMessages([
                    'validUntil' => 'Indica una fecha de vigencia válida.',
                ]);
            }

            if ($validDate->lt(today())) {
                throw ValidationException::withMessages([
                    'validUntil' => 'La vigencia de la oferta no puede ser anterior a hoy.',
                ]);
            }

            $quote->unsetRelation('professionalLines');
            $quote->unsetRelation('costs');
            $this->calculator->recalculate($quote, true);

            if ($quote->calculation_status !== 'ok') {
                throw ValidationException::withMessages([
                    'quotation' => $this->firstCalculationNote($quote) ?? 'La cotización tiene observaciones de cálculo.',
                ]);
            }

            $quote->fill([
                'valid_until' => $validDate->toDateString(),
                'status' => QuotationStatus::Emitida,
                'issued_by' => $user->id,
                'issued_at' => now(),
                'updated_by' => $user->id,
            ]);
            $quote->snapshot = $this->buildSnapshot($quote);
            $quote->save();

            $this->log($quote, $user, 'Oferta OP03 emitida al cliente', [
                'valid_until' => $validDate->toDateString(),
            ]);

            return $this->fresh($quote);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function accept(
        ServiceQuotation $quotation,
        User $user,
        array $data,
        ?UploadedFile $evidence = null
    ): ServiceQuotation {
        $this->assertCan($user, 'cotizaciones.aceptar');

        $current = ServiceQuotation::query()->find($quotation->id);
        if ($current) {
            $this->assertClientCanDecide($current, $user);
        }

        if ($current && $current->status === QuotationStatus::Emitida && $current->isExpired()) {
            $current->update(['status' => QuotationStatus::Vencida, 'updated_by' => $user->id]);

            throw ValidationException::withMessages([
                'quotation' => 'La oferta está vencida. Solicita una nueva versión a OP03.',
            ]);
        }

        return DB::transaction(function () use ($quotation, $user, $data, $evidence) {
            $quote = $this->lock($quotation);

            $this->assertClientCanDecide($quote, $user);

            if ($quote->status !== QuotationStatus::Emitida
                || ! $quote->status->canTransitionTo(QuotationStatus::Aceptada)) {
                throw ValidationException::withMessages([
                    'quotation' => 'La oferta no está emitida o ya no puede aceptarse.',
                ]);
            }

            if ($quote->isExpired()) {
                $quote->update(['status' => QuotationStatus::Vencida, 'updated_by' => $user->id]);

                throw ValidationException::withMessages([
                    'quotation' => 'La oferta está vencida. Solicita una nueva versión a OP03.',
                ]);
            }

            $name = trim((string) ($data['accepted_by_name'] ?? ''));
            $position = trim((string) ($data['accepted_by_position'] ?? ''));
            $authority = (bool) ($data['accept_authority'] ?? false);

            if ($name === '') {
                throw ValidationException::withMessages([
                    'acceptedByName' => 'Indica el nombre del representante que acepta la oferta.',
                ]);
            }

            if ($position === '') {
                throw ValidationException::withMessages([
                    'acceptedByPosition' => 'Indica el cargo del representante que acepta la oferta.',
                ]);
            }

            if (! $authority) {
                throw ValidationException::withMessages([
                    'acceptAuthority' => 'Confirma que tienes facultades para aceptar la oferta en nombre de la empresa.',
                ]);
            }

            $evidencePath = null;
            $evidenceName = null;

            if ($evidence) {
                $evidencePath = $evidence->store('quotations/'.$quote->id.'/acceptance', 'local');
                $evidenceName = $evidence->getClientOriginalName();
            }

            QuotationAcceptance::create([
                'quotation_id' => $quote->id,
                'user_id' => $user->id,
                'quotation_version' => $quote->version,
                'decision' => 'aceptada',
                'accepted_by_name' => $name,
                'accepted_by_position' => $position,
                'comments' => $this->nullableTrim($data['comments'] ?? null),
                'evidence_path' => $evidencePath,
                'evidence_original_name' => $evidenceName,
                'decided_at' => now(),
            ]);

            $quote->update([
                'status' => QuotationStatus::Aceptada,
                'accepted_at' => now(),
                'updated_by' => $user->id,
            ]);

            $request = $quote->serviceRequest;
            if ($request && $request->status->canTransitionTo(ServiceRequestStatus::CotizacionAceptada)) {
                $request->update([
                    'status' => ServiceRequestStatus::CotizacionAceptada,
                    'status_reason' => null,
                ]);
            }

            $this->createContract($quote, $user, $data, $evidencePath, $evidenceName);

            $this->log($quote, $user, 'Oferta OP03 aceptada por el cliente', [
                'accepted_by_name' => $name,
                'accepted_by_position' => $position,
            ]);

            return $this->fresh($quote);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function rejectByClient(
        ServiceQuotation $quotation,
        User $user,
        array $data,
        ?UploadedFile $evidence = null
    ): ServiceQuotation {
        $this->assertCan($user, 'cotizaciones.aceptar');

        return DB::transaction(function () use ($quotation, $user, $data, $evidence) {
            $quote = $this->lock($quotation);

            $this->assertClientCanDecide($quote, $user);

            if ($quote->status !== QuotationStatus::Emitida) {
                throw ValidationException::withMessages([
                    'quotation' => 'Solo una oferta emitida puede rechazarse.',
                ]);
            }

            $name = trim((string) ($data['accepted_by_name'] ?? ''));
            $comments = trim((string) ($data['comments'] ?? ''));

            if ($name === '') {
                throw ValidationException::withMessages([
                    'acceptedByName' => 'Indica quién rechaza la oferta.',
                ]);
            }

            if ($comments === '') {
                throw ValidationException::withMessages([
                    'comments' => 'Indica el motivo del rechazo.',
                ]);
            }

            [$evidencePath, $evidenceName] = $this->storeEvidence($quote, $evidence);

            QuotationAcceptance::create([
                'quotation_id' => $quote->id,
                'user_id' => $user->id,
                'quotation_version' => $quote->version,
                'decision' => 'rechazada',
                'accepted_by_name' => $name,
                'accepted_by_position' => $this->nullableTrim($data['accepted_by_position'] ?? null),
                'comments' => $comments,
                'evidence_path' => $evidencePath,
                'evidence_original_name' => $evidenceName,
                'decided_at' => now(),
            ]);

            $quote->update([
                'status' => QuotationStatus::Rechazada,
                'rejected_at' => now(),
                'updated_by' => $user->id,
            ]);

            $request = $quote->serviceRequest;
            if ($request && $request->status->canTransitionTo(ServiceRequestStatus::CotizacionRechazada)) {
                $request->update([
                    'status' => ServiceRequestStatus::CotizacionRechazada,
                    'status_reason' => 'Oferta rechazada por el cliente: '.$comments,
                ]);
            }

            $this->log($quote, $user, 'Oferta OP03 rechazada por el cliente', [
                'comments' => $comments,
            ]);

            return $this->fresh($quote);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function requestChanges(
        ServiceQuotation $quotation,
        User $user,
        array $data,
        ?UploadedFile $evidence = null
    ): ServiceQuotation {
        $this->assertCan($user, 'cotizaciones.aceptar');

        return DB::transaction(function () use ($quotation, $user, $data, $evidence) {
            $quote = $this->lock($quotation);

            $this->assertClientCanDecide($quote, $user);

            if ($quote->status !== QuotationStatus::Emitida
                || ! $quote->status->canTransitionTo(QuotationStatus::CambiosSolicitados)) {
                throw ValidationException::withMessages([
                    'quotation' => 'Solo una oferta emitida puede recibir una solicitud de cambios.',
                ]);
            }

            $name = trim((string) ($data['accepted_by_name'] ?? ''));
            $comments = trim((string) ($data['comments'] ?? ''));

            if ($name === '') {
                throw ValidationException::withMessages([
                    'acceptedByName' => 'Indica quién solicita los cambios.',
                ]);
            }

            if ($comments === '') {
                throw ValidationException::withMessages([
                    'comments' => 'Describe los cambios solicitados.',
                ]);
            }

            [$evidencePath, $evidenceName] = $this->storeEvidence($quote, $evidence);

            QuotationAcceptance::create([
                'quotation_id' => $quote->id,
                'user_id' => $user->id,
                'quotation_version' => $quote->version,
                'decision' => 'cambios_solicitados',
                'accepted_by_name' => $name,
                'accepted_by_position' => $this->nullableTrim($data['accepted_by_position'] ?? null),
                'comments' => $comments,
                'evidence_path' => $evidencePath,
                'evidence_original_name' => $evidenceName,
                'decided_at' => now(),
            ]);

            $quote->update([
                'status' => QuotationStatus::CambiosSolicitados,
                'updated_by' => $user->id,
            ]);

            $this->log($quote, $user, 'Cliente solicitó cambios a la oferta OP03', [
                'comments' => $comments,
            ]);

            return $this->fresh($quote);
        });
    }

    public function cancel(ServiceQuotation $quotation, User $user, ?string $comments = null): ServiceQuotation
    {
        $this->assertCan($user, 'cotizaciones.gestionar');

        return DB::transaction(function () use ($quotation, $user, $comments) {
            $quote = $this->lock($quotation);

            if (! $quote->status->canTransitionTo(QuotationStatus::Cancelada)) {
                throw ValidationException::withMessages([
                    'quotation' => 'La cotización no puede cancelarse desde su estado actual.',
                ]);
            }

            $quote->update([
                'status' => QuotationStatus::Cancelada,
                'cancelled_at' => now(),
                'updated_by' => $user->id,
            ]);

            $request = $quote->serviceRequest;
            if ($request
                && $request->status === ServiceRequestStatus::EnCotizacion
                && $request->status->canTransitionTo(ServiceRequestStatus::Clasificado)) {
                $request->update([
                    'status' => ServiceRequestStatus::Clasificado,
                    'status_reason' => $this->nullableTrim($comments),
                ]);
            }

            $this->log($quote, $user, 'Cotización OP03 cancelada', [
                'comments' => $this->nullableTrim($comments),
            ]);

            return $this->fresh($quote);
        });
    }

    public function createRevision(ServiceQuotation $quotation, User $user): ServiceQuotation
    {
        $this->assertCan($user, 'cotizaciones.gestionar');

        return DB::transaction(function () use ($quotation, $user) {
            $old = $this->lock($quotation);

            if (! $old->status->canTransitionTo(QuotationStatus::Reemplazada)) {
                throw ValidationException::withMessages([
                    'quotation' => 'Solo se puede crear una nueva versión de una oferta aprobada, emitida, rechazada, con cambios solicitados o vencida.',
                ]);
            }

            $old->load(['professionalLines', 'costs', 'deliverables', 'milestones']);

            $attributes = $old->getAttributes();
            foreach ([
                'id',
                'created_at',
                'updated_at',
                'deleted_at',
                'status',
                'version',
                'parent_quotation_id',
                'operational_case_id',
                'approved_by',
                'approved_at',
                'issued_by',
                'issued_at',
                'accepted_at',
                'rejected_at',
                'cancelled_at',
                'snapshot',
                'created_by',
                'updated_by',
                'valid_until',
            ] as $excluded) {
                unset($attributes[$excluded]);
            }

            $new = ServiceQuotation::create(array_merge($attributes, [
                'version' => (int) ServiceQuotation::query()
                    ->where('reference', $old->reference)
                    ->max('version') + 1,
                'parent_quotation_id' => $old->id,
                'status' => QuotationStatus::Borrador,
                'created_by' => $user->id,
                'updated_by' => $user->id,
                'approved_by' => null,
                'approved_at' => null,
                'issued_by' => null,
                'issued_at' => null,
                'accepted_at' => null,
                'rejected_at' => null,
                'cancelled_at' => null,
                'valid_until' => null,
                'snapshot' => null,
                'checks' => array_fill_keys(array_keys(ServiceQuotation::REQUIRED_CHECKS), false),
            ]));

            foreach (['professionalLines' => 'professionalLines', 'costs' => 'costs', 'deliverables' => 'deliverables', 'milestones' => 'milestones'] as $relation => $childRelation) {
                foreach ($old->{$relation} as $child) {
                    $childAttributes = $child->getAttributes();
                    unset($childAttributes['id'], $childAttributes['quotation_id'], $childAttributes['created_at'], $childAttributes['updated_at'], $childAttributes['deleted_at']);
                    $new->{$childRelation}()->create($childAttributes);
                }
            }

            $new->unsetRelation('professionalLines');
            $new->unsetRelation('costs');
            $this->calculator->recalculate($new, true);

            $old->update([
                'status' => QuotationStatus::Reemplazada,
                'updated_by' => $user->id,
            ]);

            $request = $new->serviceRequest;
            if ($request
                && $request->status !== ServiceRequestStatus::EnCotizacion
                && $request->status->canTransitionTo(ServiceRequestStatus::EnCotizacion)) {
                $request->update([
                    'status' => ServiceRequestStatus::EnCotizacion,
                    'status_reason' => null,
                ]);
            }

            $this->log($old, $user, 'Cotización OP03 reemplazada por nueva versión', [
                'new_version' => $new->version,
            ]);

            $this->log($new, $user, 'Nueva versión de cotización OP03 creada', [
                'parent_version' => $old->version,
            ]);

            return $this->fresh($new);
        });
    }

    protected function createContract(
        ServiceQuotation $quote,
        User $user,
        array $data,
        ?string $evidencePath,
        ?string $evidenceName
    ): ServiceContract {
        $existing = ServiceContract::query()->where('service_quotation_id', $quote->id)->first();

        if ($existing) {
            return $existing;
        }

        $quote->loadMissing(['professionalLines', 'costs', 'deliverables', 'milestones', 'serviceRequest']);

        $startsAt = null;
        if (! empty($data['starts_at'])) {
            try {
                $startsAt = Carbon::parse($data['starts_at'])->toDateString();
            } catch (\Throwable) {
                $startsAt = null;
            }
        }

        return ServiceContract::create([
            'company_id' => $quote->company_id,
            'service_request_id' => $quote->service_request_id,
            'service_quotation_id' => $quote->id,
            'reference' => $this->nextContractReference(),
            'status' => 'formalizado',
            'accepted_version' => $quote->version,
            'terms' => [
                'quotation_reference' => $quote->reference,
                'version' => $quote->version,
                'title' => $quote->title,
                'scope' => $quote->scope,
                'exclusions' => $quote->exclusions,
                'deliverables' => $quote->deliverables->map(fn ($d) => [
                    'title' => $d->title,
                    'acceptance_criteria' => $d->acceptance_criteria,
                    'accepted_by' => $d->accepted_by,
                ])->all(),
                'milestones' => $quote->milestones->map(fn ($m) => [
                    'name' => $m->name,
                    'activity' => $m->activity,
                    'date_or_condition' => $m->date_or_condition,
                    'responsible' => $m->responsible,
                ])->all(),
                'currency' => $quote->currency,
                'net_price' => (float) $quote->net_price,
                'tax_rate' => (float) $quote->tax_rate,
                'tax_amount' => (float) $quote->tax_amount,
                'client_total' => (float) $quote->client_total,
                'advance_pct' => (float) $quote->advance_pct,
                'advance_amount' => (float) $quote->advance_amount,
                'balance_amount' => (float) $quote->balance_amount,
                'valid_until' => $quote->valid_until?->toDateString(),
                'conditions' => [
                    'balance_terms' => $quote->balance_terms,
                    'collection_term_days' => $quote->collection_term_days,
                    'fiscal_treatment' => $quote->fiscal_treatment,
                    'confidentiality_ip' => $quote->confidentiality_ip,
                    'changes_cancellation' => $quote->changes_cancellation,
                    'start_conditions' => $quote->start_conditions,
                    'limits_excess' => $quote->limits_excess,
                    'reimbursables' => $quote->reimbursables,
                    'billing_method' => $quote->billing_method,
                ],
                'accepted_by' => [
                    'name' => $data['accepted_by_name'] ?? null,
                    'position' => $data['accepted_by_position'] ?? null,
                ],
                'evidence' => $evidencePath ? [
                    'path' => $evidencePath,
                    'original_name' => $evidenceName,
                ] : null,
            ],
            'accepted_at' => now(),
            'starts_at' => $startsAt,
            'created_by' => $user->id,
        ]);
    }

    protected function assertClientCanDecide(ServiceQuotation $quote, User $user): void
    {
        if ($user->isInternalStaff()) {
            return;
        }

        $belongs = $quote->company()->whereHas('users', fn ($q) => $q->where('users.id', $user->id))->exists();

        if (! $belongs) {
            throw new AuthorizationException('No perteneces a la empresa destinataria de esta oferta.');
        }
    }

    protected function assertCan(User $user, string $permission): void
    {
        if (! $user->can($permission)) {
            throw new AuthorizationException('No tienes permiso para realizar esta acción.');
        }
    }

    protected function lock(ServiceQuotation $quotation): ServiceQuotation
    {
        return ServiceQuotation::query()
            ->with(['company', 'serviceRequest'])
            ->whereKey($quotation->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    protected function fresh(ServiceQuotation $quote): ServiceQuotation
    {
        return $quote->fresh()->load([
            'company',
            'serviceRequest',
            'operationalCase',
            'professionalLines',
            'costs',
            'deliverables',
            'milestones',
            'approvals.user',
            'acceptances.user',
            'creator',
            'approver',
            'issuer',
            'contract',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSnapshot(ServiceQuotation $quote): array
    {
        $quote->loadMissing(['professionalLines', 'costs', 'deliverables', 'milestones', 'company', 'serviceRequest']);

        return [
            'generated_at' => now()->toIso8601String(),
            'quotation' => [
                'reference' => $quote->reference,
                'version' => $quote->version,
                'route' => $quote->route?->value,
                'title' => $quote->title,
                'service_family_code' => $quote->service_family_code,
                'service_module_code' => $quote->service_module_code,
                'company' => [
                    'id' => $quote->company?->id,
                    'name' => $quote->company?->name,
                    'tax_id' => $quote->company?->tax_id,
                ],
                'contact' => [
                    'name' => $quote->contact_name,
                    'role' => $quote->contact_role,
                    'email' => $quote->contact_email,
                    'phone' => $quote->contact_phone,
                ],
                'scope' => [
                    'need_objective' => $quote->need_objective,
                    'scope' => $quote->scope,
                    'exclusions' => $quote->exclusions,
                    'expected_results' => $quote->expected_results,
                    'client_inputs' => $quote->client_inputs,
                    'dependencies' => $quote->dependencies,
                    'controls_review' => $quote->controls_review,
                    'team_responsibilities' => $quote->team_responsibilities,
                ],
                'schedule' => [
                    'start_condition' => $quote->start_condition,
                    'duration' => $quote->duration,
                    'end_condition' => $quote->end_condition,
                    'participation_supervision' => $quote->participation_supervision,
                    'availability_conditions' => $quote->availability_conditions,
                ],
                'conditions' => [
                    'modality' => $quote->modality,
                    'valid_until' => $quote->valid_until?->toDateString(),
                    'currency' => $quote->currency,
                    'tax_rate' => (float) $quote->tax_rate,
                    'advance_pct' => (float) $quote->advance_pct,
                    'collection_term_days' => $quote->collection_term_days,
                    'balance_terms' => $quote->balance_terms,
                    'fiscal_treatment' => $quote->fiscal_treatment,
                    'confidentiality_ip' => $quote->confidentiality_ip,
                    'changes_cancellation' => $quote->changes_cancellation,
                    'start_conditions' => $quote->start_conditions,
                    'limits_excess' => $quote->limits_excess,
                    'reimbursables' => $quote->reimbursables,
                    'billing_method' => $quote->billing_method,
                ],
            ],
            'parameters' => [
                'coordination_pct' => (float) $quote->coordination_pct,
                'other_charges_pct' => (float) $quote->other_charges_pct,
                'source' => 'F4 Control 045 / OP03 Control 002',
            ],
            'lines' => $quote->professionalLines->map(fn ($line) => [
                'specialty' => $line->specialty,
                'category' => $line->category,
                'activity_period' => $line->activity_period,
                'hours' => (float) $line->hours,
                'honorario_usd_hh' => (float) $line->honorario_usd_hh,
                'tarifa_usd_hh' => (float) $line->tarifa_usd_hh,
                'cost_total' => (float) $line->cost_total,
                'sale_reference_total' => (float) $line->sale_reference_total,
                'availability_evidence' => $line->availability_evidence,
                'control' => $line->control,
            ])->all(),
            'costs' => $quote->costs->map(fn ($cost) => [
                'type' => $cost->type,
                'concept' => $cost->concept,
                'justification_source' => $cost->justification_source,
                'quantity' => (float) $cost->quantity,
                'unit_cost_usd' => (float) $cost->unit_cost_usd,
                'total_usd' => (float) $cost->total_usd,
                'control' => $cost->control,
            ])->all(),
            'deliverables' => $quote->deliverables->map(fn ($d) => [
                'title' => $d->title,
                'acceptance_criteria' => $d->acceptance_criteria,
                'accepted_by' => $d->accepted_by,
            ])->all(),
            'milestones' => $quote->milestones->map(fn ($m) => [
                'name' => $m->name,
                'activity' => $m->activity,
                'date_or_condition' => $m->date_or_condition,
                'responsible' => $m->responsible,
            ])->all(),
            'checks' => $quote->checks,
            'totals' => [
                'reference_sale_total' => (float) $quote->reference_sale_total,
                'honorarios_total' => (float) $quote->honorarios_total,
                'direct_costs_total' => (float) $quote->direct_costs_total,
                'indirect_costs_total' => (float) $quote->indirect_costs_total,
                'base_price' => (float) $quote->base_price,
                'net_price' => (float) $quote->net_price,
                'total_cost' => (float) $quote->total_cost,
                'estimated_result' => (float) $quote->estimated_result,
                'margin_on_sale' => (float) $quote->margin_on_sale,
                'markup_on_cost' => (float) $quote->markup_on_cost,
                'tax_amount' => (float) $quote->tax_amount,
                'client_total' => (float) $quote->client_total,
                'advance_amount' => (float) $quote->advance_amount,
                'balance_amount' => (float) $quote->balance_amount,
            ],
        ];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    protected function storeEvidence(ServiceQuotation $quote, ?UploadedFile $evidence): array
    {
        if (! $evidence) {
            return [null, null];
        }

        return [
            $evidence->store('quotations/'.$quote->id.'/acceptance', 'local'),
            $evidence->getClientOriginalName(),
        ];
    }

    protected function nextContractReference(): string
    {
        do {
            $reference = 'CTR-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (ServiceContract::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }

    protected function firstCalculationNote(ServiceQuotation $quote): ?string
    {
        $notes = $quote->calculation_notes ?? [];

        return is_array($notes) && $notes !== [] ? (string) reset($notes) : null;
    }

    protected function log(ServiceQuotation $quote, User $user, string $description, array $properties = []): void
    {
        activity('quotation')
            ->performedOn($quote)
            ->causedBy($user)
            ->withProperties(array_merge([
                'reference' => $quote->reference,
                'version' => $quote->version,
                'status' => $quote->status?->value,
            ], $properties))
            ->log($description);
    }

    protected function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
