<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\ServiceComponent;
use App\Models\ServiceModule;
use App\Models\ServiceOffering;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class OfferingForm extends Component
{
    public ?ServiceOffering $offering = null;

    public string $moduleId = '';

    public string $componentId = '';

    public string $code = '';

    public string $name = '';

    public string $description = '';

    public int $sortOrder = 1;

    public bool $isAvailable = true;

    public bool $isOther = false;

    public function mount(?ServiceOffering $offering = null): void
    {
        abort_unless(auth()->user()->can('catalogo.gestionar'), 403);

        if ($offering?->exists) {
            $this->offering = $offering;
            $this->moduleId = $offering->service_module_id;
            $this->componentId = $offering->service_component_id ?? '';
            $this->code = $offering->code;
            $this->name = $offering->name;
            $this->description = $offering->description ?? '';
            $this->sortOrder = $offering->sort_order;
            $this->isAvailable = $offering->is_available;
            $this->isOther = $offering->is_other;

            return;
        }

        $moduleCode = request()->query('module');

        $module = $moduleCode
            ? ServiceModule::where('code', $moduleCode)->first()
            : null;

        $this->moduleId = $module?->id
            ?? ServiceModule::orderBy('sort_order')->value('id')
            ?? '';
    }

    public function updatedModuleId(): void
    {
        $this->componentId = '';
    }

    public function save()
    {
        $data = $this->validate([
            'moduleId' => ['required', Rule::exists('service_modules', 'id')->whereNull('deleted_at')],
            'componentId' => [
                'nullable',
                Rule::exists('service_components', 'id')
                    ->where('service_module_id', $this->moduleId)
                    ->whereNull('deleted_at'),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('service_offerings', 'code')->ignore($this->offering?->id)->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sortOrder' => ['required', 'integer', 'min:0', 'max:9999'],
            'isAvailable' => ['boolean'],
            'isOther' => ['boolean'],
        ]);

        $payload = [
            'service_module_id' => $data['moduleId'],
            'service_component_id' => $data['componentId'] ?: null,
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'description' => trim((string) $data['description']) ?: null,
            'sort_order' => $data['sortOrder'],
            'is_available' => $data['isAvailable'],
            'is_other' => $data['isOther'],
        ];

        if ($this->offering?->exists) {
            $this->offering->update($payload);
            $message = 'Servicio actualizado correctamente.';
        } else {
            ServiceOffering::create($payload);
            $message = 'Servicio creado correctamente.';
        }

        session()->flash('status', $message);

        return redirect()->route('admin.catalogo.index', ['modulo' => $payload['service_module_id']]);
    }

    public function render()
    {
        $modules = ServiceModule::with('family')->orderBy('sort_order')->get();
        $components = $this->moduleId
            ? ServiceComponent::where('service_module_id', $this->moduleId)->orderBy('sort_order')->get()
            : collect();

        return view('livewire.admin.catalog.offering-form', [
            'modules' => $modules,
            'components' => $components,
        ]);
    }
}
