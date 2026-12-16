<?php

namespace App\Livewire\Catalog;

use App\Models\CatalogOption;
use App\Models\Norm;
use App\Models\NormEdition;
use App\Models\ServiceFamily;
use App\Models\ServiceModule;
use App\Models\ServiceOffering;
use App\Services\SubmitServiceRequest;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Show extends Component
{
    use WithFileUploads;

    public ServiceFamily $family;

    public ServiceModule $module;

    public string $step = 'selection';

    public string $freeText = '';

    /** @var array<int, string> */
    public array $selected = [];

    /** @var array<string, string> */
    public array $details = [];

    public string $scope = '';

    public string $normId = '';

    public string $editionId = '';

    public string $clauseId = '';

    public string $assistanceType = '';

    public string $documentClass = '';

    /** @var array<int, mixed> */
    public array $attachments = [];

    public function mount(ServiceFamily $family, ServiceModule $module): void
    {
        abort_unless(auth()->user()->can('catalogo.ver'), 403);

        abort_unless(
            $family->is_available
            && $module->service_family_id === $family->id
            && $module->is_available,
            404
        );

        $this->family = $family;
        $this->module = $module;
    }

    public function updatedNormId(): void
    {
        $this->editionId = '';
        $this->clauseId = '';
    }

    public function updatedEditionId(): void
    {
        $this->clauseId = '';
    }

    public function review(): void
    {
        $this->resetValidation();
        $this->validate();

        if (! $this->hasContent()) {
            $this->addError('freeText', 'Describe tu necesidad o selecciona al menos un servicio.');
            return;
        }

        if (! $this->selectionIsValid()) {
            $this->addError('selected', 'Uno o varios servicios seleccionados no están disponibles en este módulo.');
            return;
        }

        $this->step = 'review';
    }

    public function back(): void
    {
        $this->step = 'selection';
    }

    /**
     * Cancelar no crea ningún registro: solo limpia el borrador en memoria.
     */
    public function cancel(): void
    {
        $this->reset([
            'freeText', 'selected', 'details', 'scope', 'normId', 'editionId',
            'clauseId', 'assistanceType', 'documentClass', 'attachments',
        ]);
        $this->step = 'selection';
        $this->resetValidation();

        session()->flash('status', 'Solicitud cancelada. No se guardó ningún registro.');
    }

    public function submit(SubmitServiceRequest $service)
    {
        abort_unless(auth()->user()->can('solicitudes.crear'), 403);

        $this->resetValidation();
        $this->validate();

        if (! $this->hasContent()) {
            $this->addError('freeText', 'Describe tu necesidad o selecciona al menos un servicio.');
            return;
        }

        if (! $this->selectionIsValid()) {
            $this->addError('selected', 'Uno o varios servicios seleccionados no están disponibles en este módulo.');
            return;
        }

        $company = auth()->user()->activeCompany();

        abort_unless($company, 403);

        try {
            $request = $service->handle(auth()->user(), $company, $this->module, [
                'free_text' => $this->freeText,
                'selections' => collect($this->selected)
                    ->map(fn (string $offeringId) => [
                        'offering_id' => $offeringId,
                        'details' => $this->details[$offeringId] ?? null,
                    ])
                    ->values()
                    ->all(),
                'filters' => [
                    'scope' => $this->scope ?: null,
                    'norm_id' => $this->normId ?: null,
                    'edition_id' => $this->editionId ?: null,
                    'clause_id' => $this->clauseId ?: null,
                    'assistance_type' => $this->assistanceType ?: null,
                    'document_class' => $this->documentClass ?: null,
                ],
                'attachments' => $this->attachments,
            ]);
        } catch (AuthorizationException $exception) {
            $this->addError('submit', $exception->getMessage());
            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->reset([
            'freeText', 'selected', 'details', 'scope', 'normId', 'editionId',
            'clauseId', 'assistanceType', 'documentClass', 'attachments', 'step',
        ]);

        session()->flash('status', 'Requerimiento enviado correctamente. NEP lo revisará y se pondrá en contacto.');

        return redirect()->route('solicitudes.show', $request);
    }

    protected function rules(): array
    {
        return [
            'freeText' => ['nullable', 'string', 'max:10000'],
            'selected' => ['array'],
            'selected.*' => ['string', 'distinct'],
            'details' => ['array'],
            'details.*' => ['nullable', 'string', 'max:2000'],
            'scope' => ['nullable', 'string', 'max:50'],
            'normId' => ['nullable', 'string'],
            'editionId' => ['nullable', 'string'],
            'clauseId' => ['nullable', 'string'],
            'assistanceType' => ['nullable', 'string', 'max:50'],
            'documentClass' => ['nullable', 'string', 'max:50'],
            'attachments' => ['array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp,zip'],
        ];
    }

    protected function messages(): array
    {
        return [
            'attachments.max' => 'Puedes adjuntar como máximo 5 archivos.',
            'attachments.*.max' => 'Cada archivo debe pesar como máximo 10 MB.',
            'attachments.*.mimes' => 'Formato no permitido. Usa PDF, Word, Excel, imágenes o ZIP.',
        ];
    }

    protected function hasContent(): bool
    {
        return trim($this->freeText) !== '' || count(array_filter($this->selected)) > 0;
    }

    protected function selectionIsValid(): bool
    {
        $ids = collect($this->selected)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return true;
        }

        $valid = ServiceOffering::query()
            ->where('service_module_id', $this->module->id)
            ->where('is_available', true)
            ->whereIn('id', $ids->all())
            ->pluck('id');

        return $valid->count() === $ids->count();
    }

    protected function selectedOfferings(): Collection
    {
        $offerings = ServiceOffering::query()
            ->with('component')
            ->whereIn('id', collect($this->selected)->filter()->all())
            ->get()
            ->keyBy('id');

        return collect($this->selected)
            ->filter()
            ->map(fn (string $id) => $offerings->get($id))
            ->filter()
            ->values();
    }

    protected function filterSnapshot(): array
    {
        $norm = $this->normId ? Norm::find($this->normId) : null;
        $edition = $this->editionId ? NormEdition::find($this->editionId) : null;

        return [
            'scope' => $this->scope ?: null,
            'scope_label' => CatalogOption::labelFor('alcance', $this->scope ?: null),
            'norm' => $norm ? ['code' => $norm->code, 'name' => $norm->name] : null,
            'edition' => $edition ? ['label' => $edition->label, 'year' => $edition->year] : null,
            'assistance_type' => $this->assistanceType ?: null,
            'assistance_type_label' => CatalogOption::labelFor('tipo_asistencia', $this->assistanceType ?: null),
            'document_class' => $this->documentClass ?: null,
            'document_class_label' => CatalogOption::labelFor('clase_documento', $this->documentClass ?: null),
        ];
    }

    public function render()
    {
        $components = $this->module->components()
            ->with(['offerings' => fn ($query) => $query->where('is_available', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $norms = Norm::query()
            ->where('is_active', true)
            ->with(['editions' => function ($query) {
                $query->where('is_active', true)
                    ->orderByDesc('year')
                    ->with(['clauses' => fn ($clauseQuery) => $clauseQuery->orderBy('sort_order')]);
            }])
            ->orderBy('code')
            ->get();

        $selectedNorm = $this->normId ? $norms->firstWhere('id', $this->normId) : null;
        $editionOptions = $selectedNorm?->editions ?? collect();
        $selectedEdition = $this->editionId ? $editionOptions->firstWhere('id', $this->editionId) : null;
        $clauseOptions = $selectedEdition?->clauses ?? collect();

        return view('livewire.catalog.show', [
            'components' => $components,
            'norms' => $norms,
            'editionOptions' => $editionOptions,
            'clauseOptions' => $clauseOptions,
            'scopeOptions' => CatalogOption::optionsFor('alcance'),
            'assistanceOptions' => CatalogOption::optionsFor('tipo_asistencia'),
            'documentOptions' => CatalogOption::optionsFor('clase_documento'),
            'selectedOfferings' => $this->selectedOfferings(),
            'filterSnapshot' => $this->filterSnapshot(),
            'canCreateRequests' => auth()->user()->can('solicitudes.crear'),
            'selectedNorm' => $selectedNorm,
            'selectedEdition' => $selectedEdition,
        ]);
    }
}
