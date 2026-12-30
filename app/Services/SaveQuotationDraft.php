<?php

namespace App\Services;

use App\Models\RateParameter;
use App\Models\ServiceQuotation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveQuotationDraft
{
    public function __construct(private readonly QuotationCalculator $calculator) {}

    /**
     * Guarda los datos y secciones de una cotización editable y recalcula totales.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $children
     */
    public function handle(ServiceQuotation $quotation, User $user, array $data, array $children = []): ServiceQuotation
    {
        if (! $user->can('cotizaciones.gestionar') && ! $user->can('cotizaciones.crear')) {
            throw new AuthorizationException('No tienes permiso para editar cotizaciones.');
        }

        return DB::transaction(function () use ($quotation, $user, $data, $children) {
            /** @var ServiceQuotation $quote */
            $quote = ServiceQuotation::query()->whereKey($quotation->id)->lockForUpdate()->firstOrFail();

            if (! $quote->isEditable()) {
                throw ValidationException::withMessages([
                    'quotation' => 'Solo se puede editar una cotización en borrador o en revisión.',
                ]);
            }

            $allowed = [
                'title',
                'route',
                'contact_name',
                'contact_role',
                'contact_email',
                'contact_phone',
                'need_objective',
                'scope',
                'exclusions',
                'expected_results',
                'client_inputs',
                'dependencies',
                'controls_review',
                'team_responsibilities',
                'start_condition',
                'duration',
                'end_condition',
                'participation_supervision',
                'availability_conditions',
                'modality',
                'valid_until',
                'currency',
                'tax_rate',
                'advance_pct',
                'collection_term_days',
                'balance_terms',
                'fiscal_treatment',
                'confidentiality_ip',
                'changes_cancellation',
                'start_conditions',
                'limits_excess',
                'reimbursables',
                'billing_method',
                'commercial_supplement',
                'alternate_base_price',
                'price_justification',
                'discount_usd',
                'coordination_pct',
                'other_charges_pct',
                'economic_rationale',
                'checks',
            ];

            $payload = [];

            foreach ($allowed as $field) {
                if (array_key_exists($field, $data)) {
                    $payload[$field] = $data[$field];
                }
            }

            if (array_key_exists('alternate_base_price', $payload)) {
                $payload['alternate_base_price'] = $this->nullableNumber($payload['alternate_base_price']);
            }

            if (isset($data['checks']) && is_array($data['checks'])) {
                $checks = [];
                foreach (array_keys(ServiceQuotation::REQUIRED_CHECKS) as $key) {
                    $checks[$key] = (bool) ($data['checks'][$key] ?? false);
                }
                $payload['checks'] = $checks;
            }

            $payload['updated_by'] = $user->id;
            $quote->update($payload);

            if (array_key_exists('lines', $children)) {
                $quote->professionalLines()->delete();
                $this->createLines($quote, is_array($children['lines']) ? $children['lines'] : []);
            }

            if (array_key_exists('costs', $children)) {
                $quote->costs()->delete();
                $this->createCosts($quote, is_array($children['costs']) ? $children['costs'] : []);
            }

            if (array_key_exists('deliverables', $children)) {
                $quote->deliverables()->delete();
                $this->createDeliverables($quote, is_array($children['deliverables']) ? $children['deliverables'] : []);
            }

            if (array_key_exists('milestones', $children)) {
                $quote->milestones()->delete();
                $this->createMilestones($quote, is_array($children['milestones']) ? $children['milestones'] : []);
            }

            $quote->unsetRelation('professionalLines');
            $quote->unsetRelation('costs');

            $this->calculator->recalculate($quote, true);

            activity('quotation')
                ->performedOn($quote)
                ->causedBy($user)
                ->withProperties([
                    'reference' => $quote->reference,
                    'version' => $quote->version,
                    'calculation_status' => $quote->calculation_status,
                    'net_price' => (float) $quote->net_price,
                ])
                ->log('Cotización OP03 guardada');

            return $quote->fresh()->load([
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
     * @param  array<int, array<string, mixed>>  $lines
     */
    protected function createLines(ServiceQuotation $quote, array $lines): void
    {
        $params = $this->parameters();
        $order = 0;

        foreach ($lines as $line) {
            if (! is_array($line)) {
                continue;
            }

            $category = (string) ($line['category'] ?? 'intermedio');
            $defaults = $params[$category] ?? ['honorario' => 0, 'tarifa' => 0];

            $quote->professionalLines()->create([
                'sort_order' => $order++,
                'specialty' => $this->nullableTrim($line['specialty'] ?? null),
                'category' => $category,
                'activity_period' => $this->nullableTrim($line['activity_period'] ?? null),
                'hours' => $this->number($line['hours'] ?? 0),
                'honorario_usd_hh' => $this->number($line['honorario_usd_hh'] ?? $defaults['honorario']),
                'tarifa_usd_hh' => $this->number($line['tarifa_usd_hh'] ?? $defaults['tarifa']),
                'availability_evidence' => $this->nullableTrim($line['availability_evidence'] ?? null),
                'control' => 'revisar',
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $costs
     */
    protected function createCosts(ServiceQuotation $quote, array $costs): void
    {
        $order = 0;

        foreach ($costs as $cost) {
            if (! is_array($cost)) {
                continue;
            }

            $type = ($cost['type'] ?? 'directo') === 'indirecto' ? 'indirecto' : 'directo';

            $quote->costs()->create([
                'sort_order' => $order++,
                'type' => $type,
                'concept' => $this->nullableTrim($cost['concept'] ?? null),
                'justification_source' => $this->nullableTrim($cost['justification_source'] ?? null),
                'quantity' => $this->number($cost['quantity'] ?? 1),
                'unit_cost_usd' => $this->number($cost['unit_cost_usd'] ?? 0),
                'total_usd' => 0,
                'control' => 'revisar',
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $deliverables
     */
    protected function createDeliverables(ServiceQuotation $quote, array $deliverables): void
    {
        $order = 0;

        foreach (array_slice($deliverables, 0, 4) as $deliverable) {
            if (! is_array($deliverable)) {
                continue;
            }

            $title = $this->nullableTrim($deliverable['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $quote->deliverables()->create([
                'sort_order' => $order++,
                'title' => $title,
                'acceptance_criteria' => $this->nullableTrim($deliverable['acceptance_criteria'] ?? null),
                'accepted_by' => $this->nullableTrim($deliverable['accepted_by'] ?? null),
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $milestones
     */
    protected function createMilestones(ServiceQuotation $quote, array $milestones): void
    {
        $order = 0;

        foreach (array_slice($milestones, 0, 6) as $milestone) {
            if (! is_array($milestone)) {
                continue;
            }

            $name = $this->nullableTrim($milestone['name'] ?? null);

            if ($name === null) {
                continue;
            }

            $quote->milestones()->create([
                'sort_order' => $order++,
                'name' => $name,
                'activity' => $this->nullableTrim($milestone['activity'] ?? null),
                'date_or_condition' => $this->nullableTrim($milestone['date_or_condition'] ?? null),
                'responsible' => $this->nullableTrim($milestone['responsible'] ?? null),
            ]);
        }
    }

    /**
     * @return array<string, array{honorario: float, tarifa: float}>
     */
    protected function parameters(): array
    {
        $rows = RateParameter::query()->orderByDesc('created_at')->get()->unique('code')->keyBy('code');
        $result = [];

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

        return $result;
    }

    protected function number(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        return (float) str_replace(',', '.', (string) $value);
    }

    protected function nullableNumber(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->number($value);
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
