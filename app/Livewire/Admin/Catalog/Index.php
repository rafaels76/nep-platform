<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\ServiceFamily;
use App\Models\ServiceModule;
use App\Models\ServiceOffering;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    #[Url(as: 'modulo')]
    public ?string $moduleId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('catalogo.gestionar'), 403);

        if (! $this->moduleId || ! ServiceModule::whereKey($this->moduleId)->exists()) {
            $this->moduleId = ServiceModule::query()
                ->orderBy('sort_order')
                ->value('id');
        }
    }

    public function selectModule(string $moduleId): void
    {
        $this->moduleId = ServiceModule::findOrFail($moduleId)->id;
    }

    public function toggleFamily(string $familyId): void
    {
        $family = ServiceFamily::findOrFail($familyId);
        $family->update(['is_available' => ! $family->is_available]);

        session()->flash('status', 'Disponibilidad de la familia actualizada.');
    }

    public function toggleModule(string $moduleId): void
    {
        $module = ServiceModule::findOrFail($moduleId);
        $module->update(['is_available' => ! $module->is_available]);

        session()->flash('status', 'Disponibilidad del módulo actualizada.');
    }

    public function toggleOffering(string $offeringId): void
    {
        $offering = ServiceOffering::findOrFail($offeringId);
        $offering->update(['is_available' => ! $offering->is_available]);

        session()->flash('status', 'Disponibilidad del servicio actualizada.');
    }

    public function render()
    {
        $families = ServiceFamily::query()
            ->with(['modules' => fn ($query) => $query->withCount('offerings')->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $module = $this->moduleId
            ? ServiceModule::with([
                'family',
                'components' => fn ($query) => $query->orderBy('sort_order'),
                'components.offerings' => fn ($query) => $query->orderBy('sort_order'),
            ])->find($this->moduleId)
            : null;

        return view('livewire.admin.catalog.index', [
            'families' => $families,
            'module' => $module,
        ]);
    }
}
