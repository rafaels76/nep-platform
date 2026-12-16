<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\CatalogOption;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class OptionIndex extends Component
{
    public string $type = 'alcance';

    public string $code = '';

    public string $label = '';

    public int $sortOrder = 1;

    public ?string $editingId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('catalogo.gestionar'), 403);
    }

    public function edit(string $optionId): void
    {
        $option = CatalogOption::findOrFail($optionId);

        $this->editingId = $option->id;
        $this->type = $option->type;
        $this->code = $option->code;
        $this->label = $option->label;
        $this->sortOrder = $option->sort_order;
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'code', 'label', 'sortOrder']);
        $this->sortOrder = 1;
    }

    public function save(): void
    {
        $data = $this->validate([
            'type' => ['required', Rule::in(array_keys(CatalogOption::TYPES))],
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('catalog_options', 'code')
                    ->where(fn ($query) => $query->where('type', $this->type))
                    ->ignore($this->editingId)
                    ->whereNull('deleted_at'),
            ],
            'label' => ['required', 'string', 'max:150'],
            'sortOrder' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        $payload = [
            'type' => $data['type'],
            'code' => trim($data['code']),
            'label' => trim($data['label']),
            'sort_order' => $data['sortOrder'],
        ];

        if ($this->editingId) {
            CatalogOption::findOrFail($this->editingId)->update($payload);
            $message = 'Opción actualizada correctamente.';
        } else {
            CatalogOption::create($payload + ['is_active' => true]);
            $message = 'Opción creada correctamente.';
        }

        $this->cancelEdit();

        session()->flash('status', $message);
    }

    public function toggleOption(string $optionId): void
    {
        $option = CatalogOption::findOrFail($optionId);
        $option->update(['is_active' => ! $option->is_active]);

        session()->flash('status', 'Estado de la opción actualizado.');
    }

    public function render()
    {
        $options = CatalogOption::query()
            ->orderBy('type')
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get()
            ->groupBy('type');

        return view('livewire.admin.catalog.option-index', [
            'optionsByType' => $options,
            'types' => CatalogOption::TYPES,
        ]);
    }
}
