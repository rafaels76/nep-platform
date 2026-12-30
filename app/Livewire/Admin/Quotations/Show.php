<?php

namespace App\Livewire\Admin\Quotations;

use App\Enums\QuotationRoute;
use App\Models\QuotationProfessionalLine;
use App\Models\RateParameter;
use App\Models\ServiceQuotation;
use App\Services\QuotationWorkflow;
use App\Services\SaveQuotationDraft;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public ServiceQuotation $quotation;

    public string $title = '';

    public string $route = 'directa';

    public string $contactName = '';

    public string $contactRole = '';

    public string $contactEmail = '';

    public string $contactPhone = '';

    public string $needObjective = '';

    public string $scope = '';

    public string $exclusions = '';

    public string $expectedResults = '';

    public string $clientInputs = '';

    public string $dependencies = '';

    public string $controlsReview = '';

    public string $teamResponsibilities = '';

    public string $startCondition = '';

    public string $duration = '';

    public string $endCondition = '';

    public string $participationSupervision = '';

    public string $availabilityConditions = '';

    public string $modality = 'precio_fijo';

    public string $validUntil = '';

    public string $currency = 'USD';

    public $taxRatePct = 0;

    public $advancePct = 50;

    public $collectionTermDays = 30;

    public string $balanceTerms = '';

    public string $fiscalTreatment = '';

    public string $confidentialityIp = '';

    public string $changesCancellation = '';

    public string $startConditions = '';

    public string $limitsExcess = '';

    public string $reimbursables = '';

    public string $billingMethod = '';

    public $commercialSupplement = 0;

    public $alternateBasePrice = '';

    public string $priceJustification = '';

    public $discountUsd = 0;

    public $coordinationPct = 5;

    public $otherChargesPct = 2;

    public string $economicRationale = '';

    /** @var array<string, bool> */
    public array $checks = [];

    /** @var array<int, array<string, mixed>> */
    public array $lines = [];

    /** @var array<int, array<string, mixed>> */
    public array $costs = [];

    /** @var array<int, array<string, mixed>> */
    public array $deliverables = [];

    /** @var array<int, array<string, mixed>> */
    public array $milestones = [];

    public string $approvalAuthority = '';

    public string $approvalComments = '';

    public function mount(ServiceQuotation $quotation): void
    {
        $this->quotation = $quotation->load([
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
            'contract',
        ]);

        $user = auth()->user();

        abort_unless(
            $user->isInternalStaff()
            || $user->can('cotizaciones.gestionar')
            || $user->can('cotizaciones.crear')
            || $user->can('cotizaciones.aprobar')
            || $user->can('cotizaciones.emitir'),
            403
        );

        abort_unless($user->can('view', $this->quotation), 403);

        $this->hydrateFromModel();
    }

    protected function hydrateFromModel(): void
    {
        $quote = $this->quotation;

        $this->title = $quote->title;
        $this->route = $quote->route?->value ?? 'directa';
        $this->contactName = (string) $quote->contact_name;
        $this->contactRole = (string) $quote->contact_role;
        $this->contactEmail = (string) $quote->contact_email;
        $this->contactPhone = (string) $quote->contact_phone;
        $this->needObjective = (string) $quote->need_objective;
        $this->scope = (string) $quote->scope;
        $this->exclusions = (string) $quote->exclusions;
        $this->expectedResults = (string) $quote->expected_results;
        $this->clientInputs = (string) $quote->client_inputs;
        $this->dependencies = (string) $quote->dependencies;
        $this->controlsReview = (string) $quote->controls_review;
        $this->teamResponsibilities = (string) $quote->team_responsibilities;
        $this->startCondition = (string) $quote->start_condition;
        $this->duration = (string) $quote->duration;
        $this->endCondition = (string) $quote->end_condition;
        $this->participationSupervision = (string) $quote->participation_supervision;
        $this->availabilityConditions = (string) $quote->availability_conditions;
        $this->modality = $quote->modality;
        $this->validUntil = $quote->valid_until?->format('Y-m-d') ?? '';
        $this->currency = $quote->currency;
        $this->taxRatePct = (float) $quote->tax_rate * 100;
        $this->advancePct = (float) $quote->advance_pct * 100;
        $this->collectionTermDays = (int) $quote->collection_term_days;
        $this->balanceTerms = (string) $quote->balance_terms;
        $this->fiscalTreatment = (string) $quote->fiscal_treatment;
        $this->confidentialityIp = (string) $quote->confidentiality_ip;
        $this->changesCancellation = (string) $quote->changes_cancellation;
        $this->startConditions = (string) $quote->start_conditions;
        $this->limitsExcess = (string) $quote->limits_excess;
        $this->reimbursables = (string) $quote->reimbursables;
        $this->billingMethod = (string) $quote->billing_method;
        $this->commercialSupplement = (float) $quote->commercial_supplement;
        $this->alternateBasePrice = $quote->alternate_base_price !== null ? (float) $quote->alternate_base_price : '';
        $this->priceJustification = (string) $quote->price_justification;
        $this->discountUsd = (float) $quote->discount_usd;
        $this->coordinationPct = (float) $quote->coordination_pct * 100;
        $this->otherChargesPct = (float) $quote->other_charges_pct * 100;
        $this->economicRationale = (string) $quote->economic_rationale;

        $this->checks = [];
        foreach (array_keys(ServiceQuotation::REQUIRED_CHECKS) as $key) {
            $this->checks[$key] = (bool) data_get($quote->checks, $key, false);
        }

        $this->lines = $quote->professionalLines->map(fn ($line) => [
            'specialty' => $line->specialty,
            'category' => $line->category,
            'activity_period' => $line->activity_period,
            'hours' => (float) $line->hours,
            'honorario_usd_hh' => (float) $line->honorario_usd_hh,
            'tarifa_usd_hh' => (float) $line->tarifa_usd_hh,
            'availability_evidence' => $line->availability_evidence,
        ])->all();

        $this->costs = $quote->costs->map(fn ($cost) => [
            'type' => $cost->type,
            'concept' => $cost->concept,
            'justification_source' => $cost->justification_source,
            'quantity' => (float) $cost->quantity,
            'unit_cost_usd' => (float) $cost->unit_cost_usd,
        ])->all();

        $this->deliverables = $quote->deliverables->map(fn ($deliverable) => [
            'title' => $deliverable->title,
            'acceptance_criteria' => $deliverable->acceptance_criteria,
            'accepted_by' => $deliverable->accepted_by,
        ])->all();

        $this->milestones = $quote->milestones->map(fn ($milestone) => [
            'name' => $milestone->name,
            'activity' => $milestone->activity,
            'date_or_condition' => $milestone->date_or_condition,
            'responsible' => $milestone->responsible,
        ])->all();

        $this->approvalAuthority = '';
        $this->approvalComments = '';
    }

    public function updatedLines($value, $key = null): void
    {
        if (! $key) {
            return;
        }

        $parts = explode('.', (string) $key);

        if (count($parts) !== 2 || $parts[1] !== 'category') {
            return;
        }

        $index = (int) $parts[0];
        $category = (string) ($this->lines[$index]['category'] ?? '');
        $params = $this->rateParameters();

        if (isset($params[$category])) {
            $this->lines[$index]['honorario_usd_hh'] = $params[$category]['honorario'];
            $this->lines[$index]['tarifa_usd_hh'] = $params[$category]['tarifa'];
        }
    }

    public function addLine(string $category = 'intermedio'): void
    {
        $params = $this->rateParameters();
        $defaults = $params[$category] ?? ['honorario' => 0, 'tarifa' => 0];

        $this->lines[] = [
            'specialty' => '',
            'category' => $category,
            'activity_period' => '',
            'hours' => 1,
            'honorario_usd_hh' => $defaults['honorario'],
            'tarifa_usd_hh' => $defaults['tarifa'],
            'availability_evidence' => '',
        ];
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function addCost(string $type = 'directo'): void
    {
        $this->costs[] = [
            'type' => $type === 'indirecto' ? 'indirecto' : 'directo',
            'concept' => '',
            'justification_source' => '',
            'quantity' => 1,
            'unit_cost_usd' => 0,
        ];
    }

    public function removeCost(int $index): void
    {
        unset($this->costs[$index]);
        $this->costs = array_values($this->costs);
    }

    public function addDeliverable(): void
    {
        if (count($this->deliverables) >= 4) {
            $this->addError('deliverables', 'El generador admite como máximo 4 entregables.');

            return;
        }

        $this->deliverables[] = [
            'title' => '',
            'acceptance_criteria' => '',
            'accepted_by' => '',
        ];
    }

    public function removeDeliverable(int $index): void
    {
        unset($this->deliverables[$index]);
        $this->deliverables = array_values($this->deliverables);
    }

    public function addMilestone(): void
    {
        if (count($this->milestones) >= 6) {
            $this->addError('milestones', 'Puedes registrar hasta 6 hitos.');

            return;
        }

        $this->milestones[] = [
            'name' => '',
            'activity' => '',
            'date_or_condition' => '',
            'responsible' => '',
        ];
    }

    public function removeMilestone(int $index): void
    {
        unset($this->milestones[$index]);
        $this->milestones = array_values($this->milestones);
    }

    public function save(SaveQuotationDraft $service): void
    {
        if ($this->persistDraft($service)) {
            session()->flash('status', 'Cotización guardada y recalculada.');
        }
    }

    public function submitForReview(SaveQuotationDraft $draft, QuotationWorkflow $workflow): void
    {
        if (! $this->persistDraft($draft)) {
            return;
        }

        $this->runWorkflow(fn () => $workflow->submitForReview($this->quotation, auth()->user()), 'Cotización enviada a revisión.');
    }

    public function submitForApproval(SaveQuotationDraft $draft, QuotationWorkflow $workflow): void
    {
        if (! $this->persistDraft($draft)) {
            return;
        }

        $this->runWorkflow(fn () => $workflow->submitForApproval($this->quotation, auth()->user()), 'Cotización enviada a aprobación interna.');
    }

    public function approve(QuotationWorkflow $workflow): void
    {
        $this->runWorkflow(
            fn () => $workflow->approve(
                $this->quotation,
                auth()->user(),
                $this->checks,
                $this->approvalAuthority,
                $this->approvalComments ?: null
            ),
            'Cotización aprobada internamente.'
        );
    }

    public function rejectApproval(QuotationWorkflow $workflow): void
    {
        $this->runWorkflow(
            fn () => $workflow->rejectApproval(
                $this->quotation,
                auth()->user(),
                $this->approvalAuthority,
                $this->approvalComments
            ),
            'Cotización devuelta a borrador.'
        );
    }

    public function issue(QuotationWorkflow $workflow): void
    {
        $this->validate([
            'validUntil' => ['required', 'date'],
        ], [
            'validUntil.required' => 'Indica la fecha de vigencia de la oferta.',
            'validUntil.date' => 'La fecha de vigencia no es válida.',
        ]);

        $this->runWorkflow(
            fn () => $workflow->issue($this->quotation, auth()->user(), $this->validUntil),
            'Oferta emitida al cliente.'
        );
    }

    public function cancel(QuotationWorkflow $workflow): void
    {
        $this->runWorkflow(
            fn () => $workflow->cancel($this->quotation, auth()->user(), $this->approvalComments ?: null),
            'Cotización cancelada.'
        );
    }

    public function createRevision(QuotationWorkflow $workflow)
    {
        try {
            $new = $workflow->createRevision($this->quotation, auth()->user());
        } catch (AuthorizationException $exception) {
            $this->addError('quotation', $exception->getMessage());

            return null;
        } catch (ValidationException $exception) {
            $this->addErrorsFromException($exception);

            return null;
        }

        session()->flash('status', 'Nueva versión creada en borrador.');

        return redirect()->route('admin.cotizaciones.show', $new);
    }

    protected function persistDraft(SaveQuotationDraft $service): bool
    {
        $this->validate($this->draftRules(), $this->draftMessages());

        try {
            $this->quotation = $service->handle(
                $this->quotation,
                auth()->user(),
                $this->draftPayload(),
                $this->childrenPayload()
            );
        } catch (AuthorizationException $exception) {
            $this->addError('quotation', $exception->getMessage());

            return false;
        } catch (ValidationException $exception) {
            $this->addErrorsFromException($exception);

            return false;
        }

        $this->hydrateFromModel();

        return true;
    }

    protected function runWorkflow(callable $action, string $successMessage): void
    {
        try {
            $this->quotation = $action();
        } catch (AuthorizationException $exception) {
            $this->addError('quotation', $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            $this->addErrorsFromException($exception);

            return;
        }

        $this->hydrateFromModel();
        session()->flash('status', $successMessage);
    }

    protected function addErrorsFromException(ValidationException $exception): void
    {
        foreach ($exception->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $this->addError($field, $message);
            }
        }
    }

    protected function draftRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'route' => ['required', Rule::in(array_keys(QuotationRoute::options()))],
            'contactName' => ['nullable', 'string', 'max:255'],
            'contactRole' => ['nullable', 'string', 'max:255'],
            'contactEmail' => ['nullable', 'email', 'max:255'],
            'contactPhone' => ['nullable', 'string', 'max:255'],
            'needObjective' => ['nullable', 'string', 'max:5000'],
            'scope' => ['nullable', 'string', 'max:10000'],
            'exclusions' => ['nullable', 'string', 'max:5000'],
            'expectedResults' => ['nullable', 'string', 'max:5000'],
            'clientInputs' => ['nullable', 'string', 'max:5000'],
            'dependencies' => ['nullable', 'string', 'max:5000'],
            'controlsReview' => ['nullable', 'string', 'max:5000'],
            'teamResponsibilities' => ['nullable', 'string', 'max:5000'],
            'startCondition' => ['nullable', 'string', 'max:2000'],
            'duration' => ['nullable', 'string', 'max:255'],
            'endCondition' => ['nullable', 'string', 'max:255'],
            'participationSupervision' => ['nullable', 'string', 'max:5000'],
            'availabilityConditions' => ['nullable', 'string', 'max:5000'],
            'modality' => ['required', 'in:precio_fijo,por_hh'],
            'validUntil' => ['nullable', 'date'],
            'currency' => ['required', 'string', 'max:3'],
            'taxRatePct' => ['numeric', 'min:0', 'max:100'],
            'advancePct' => ['numeric', 'min:0', 'max:100'],
            'collectionTermDays' => ['required', 'integer', 'min:1', 'max:60'],
            'balanceTerms' => ['nullable', 'string', 'max:2000'],
            'fiscalTreatment' => ['nullable', 'string', 'max:2000'],
            'confidentialityIp' => ['nullable', 'string', 'max:2000'],
            'changesCancellation' => ['nullable', 'string', 'max:2000'],
            'startConditions' => ['nullable', 'string', 'max:2000'],
            'limitsExcess' => ['nullable', 'string', 'max:2000'],
            'reimbursables' => ['nullable', 'string', 'max:2000'],
            'billingMethod' => ['nullable', 'string', 'max:2000'],
            'commercialSupplement' => ['numeric', 'min:0'],
            'alternateBasePrice' => ['nullable', 'numeric', 'min:0'],
            'priceJustification' => ['nullable', 'string', 'max:2000'],
            'discountUsd' => ['numeric', 'min:0'],
            'coordinationPct' => ['numeric', 'min:0', 'max:99'],
            'otherChargesPct' => ['numeric', 'min:0', 'max:99'],
            'economicRationale' => ['nullable', 'string', 'max:5000'],
            'lines' => ['array', 'max:20'],
            'lines.*.category' => ['required', Rule::in(array_keys(QuotationProfessionalLine::CATEGORIES))],
            'lines.*.specialty' => ['nullable', 'string', 'max:255'],
            'lines.*.activity_period' => ['nullable', 'string', 'max:255'],
            'lines.*.hours' => ['required', 'numeric', 'min:0'],
            'lines.*.honorario_usd_hh' => ['required', 'numeric', 'min:0'],
            'lines.*.tarifa_usd_hh' => ['required', 'numeric', 'min:0'],
            'lines.*.availability_evidence' => ['nullable', 'string', 'max:1000'],
            'costs' => ['array', 'max:30'],
            'costs.*.type' => ['required', 'in:directo,indirecto'],
            'costs.*.concept' => ['nullable', 'string', 'max:255'],
            'costs.*.justification_source' => ['nullable', 'string', 'max:2000'],
            'costs.*.quantity' => ['required', 'numeric', 'min:0'],
            'costs.*.unit_cost_usd' => ['required', 'numeric', 'min:0'],
            'deliverables' => ['array', 'max:4'],
            'deliverables.*.title' => ['nullable', 'string', 'max:255'],
            'deliverables.*.acceptance_criteria' => ['nullable', 'string', 'max:2000'],
            'deliverables.*.accepted_by' => ['nullable', 'string', 'max:255'],
            'milestones' => ['array', 'max:6'],
            'milestones.*.name' => ['nullable', 'string', 'max:255'],
            'milestones.*.activity' => ['nullable', 'string', 'max:2000'],
            'milestones.*.date_or_condition' => ['nullable', 'string', 'max:255'],
            'milestones.*.responsible' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function draftMessages(): array
    {
        return [
            'lines.max' => 'El generador admite como máximo 20 líneas de HH.',
            'costs.max' => 'El generador admite como máximo 30 líneas de costos.',
            'deliverables.max' => 'El generador admite como máximo 4 entregables.',
            'milestones.max' => 'Puedes registrar hasta 6 hitos.',
        ];
    }

    protected function draftPayload(): array
    {
        return [
            'title' => $this->title,
            'route' => $this->route,
            'contact_name' => $this->contactName !== '' ? $this->contactName : null,
            'contact_role' => $this->contactRole !== '' ? $this->contactRole : null,
            'contact_email' => $this->contactEmail !== '' ? $this->contactEmail : null,
            'contact_phone' => $this->contactPhone !== '' ? $this->contactPhone : null,
            'need_objective' => $this->needObjective !== '' ? $this->needObjective : null,
            'scope' => $this->scope !== '' ? $this->scope : null,
            'exclusions' => $this->exclusions !== '' ? $this->exclusions : null,
            'expected_results' => $this->expectedResults !== '' ? $this->expectedResults : null,
            'client_inputs' => $this->clientInputs !== '' ? $this->clientInputs : null,
            'dependencies' => $this->dependencies !== '' ? $this->dependencies : null,
            'controls_review' => $this->controlsReview !== '' ? $this->controlsReview : null,
            'team_responsibilities' => $this->teamResponsibilities !== '' ? $this->teamResponsibilities : null,
            'start_condition' => $this->startCondition !== '' ? $this->startCondition : null,
            'duration' => $this->duration !== '' ? $this->duration : null,
            'end_condition' => $this->endCondition !== '' ? $this->endCondition : null,
            'participation_supervision' => $this->participationSupervision !== '' ? $this->participationSupervision : null,
            'availability_conditions' => $this->availabilityConditions !== '' ? $this->availabilityConditions : null,
            'modality' => $this->modality,
            'valid_until' => $this->validUntil !== '' ? $this->validUntil : null,
            'currency' => strtoupper($this->currency),
            'tax_rate' => (float) $this->taxRatePct / 100,
            'advance_pct' => (float) $this->advancePct / 100,
            'collection_term_days' => (int) $this->collectionTermDays,
            'balance_terms' => $this->balanceTerms !== '' ? $this->balanceTerms : null,
            'fiscal_treatment' => $this->fiscalTreatment !== '' ? $this->fiscalTreatment : null,
            'confidentiality_ip' => $this->confidentialityIp !== '' ? $this->confidentialityIp : null,
            'changes_cancellation' => $this->changesCancellation !== '' ? $this->changesCancellation : null,
            'start_conditions' => $this->startConditions !== '' ? $this->startConditions : null,
            'limits_excess' => $this->limitsExcess !== '' ? $this->limitsExcess : null,
            'reimbursables' => $this->reimbursables !== '' ? $this->reimbursables : null,
            'billing_method' => $this->billingMethod !== '' ? $this->billingMethod : null,
            'commercial_supplement' => (float) $this->commercialSupplement,
            'alternate_base_price' => $this->alternateBasePrice === '' || $this->alternateBasePrice === null ? null : (float) $this->alternateBasePrice,
            'price_justification' => $this->priceJustification !== '' ? $this->priceJustification : null,
            'discount_usd' => (float) $this->discountUsd,
            'coordination_pct' => (float) $this->coordinationPct / 100,
            'other_charges_pct' => (float) $this->otherChargesPct / 100,
            'economic_rationale' => $this->economicRationale !== '' ? $this->economicRationale : null,
            'checks' => $this->checks,
        ];
    }

    protected function childrenPayload(): array
    {
        return [
            'lines' => array_values($this->lines),
            'costs' => array_values($this->costs),
            'deliverables' => array_values($this->deliverables),
            'milestones' => array_values($this->milestones),
        ];
    }

    /**
     * @return array<string, array{honorario: float, tarifa: float, label: string}>
     */
    protected function rateParameters(): array
    {
        $rows = RateParameter::query()->orderByDesc('created_at')->get()->unique('code')->keyBy('code');
        $result = [];

        foreach (QuotationProfessionalLine::CATEGORIES as $code => $label) {
            $row = $rows->get($code);
            $result[$code] = [
                'honorario' => $row ? (float) $row->honorario_usd_hh : 0.0,
                'tarifa' => $row ? (float) $row->tarifa_usd_hh : 0.0,
                'label' => $label,
            ];
        }

        return $result;
    }

    public function render()
    {
        $this->quotation->refresh()->load([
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
            'contract',
        ]);

        $user = auth()->user();

        $parametersAuthorized = RateParameter::query()
            ->orderByDesc('created_at')
            ->get()
            ->unique('code')
            ->every(fn (RateParameter $parameter) => $parameter->status === 'vigente');

        return view('livewire.admin.quotations.show', [
            'rateParameters' => $this->rateParameters(),
            'parametersAuthorized' => $parametersAuthorized,
            'canManage' => $user->can('cotizaciones.gestionar') || $user->can('cotizaciones.crear'),
            'canApprove' => $user->can('cotizaciones.aprobar'),
            'canIssue' => $user->can('cotizaciones.emitir'),
            'editable' => $this->quotation->isEditable() && ($user->can('cotizaciones.gestionar') || $user->can('cotizaciones.crear')),
            'requiredChecks' => ServiceQuotation::REQUIRED_CHECKS,
            'routeOptions' => QuotationRoute::options(),
        ]);
    }
}
