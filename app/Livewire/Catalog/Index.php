<?php

namespace App\Livewire\Catalog;

use App\Models\ServiceFamily;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()->can('catalogo.ver'), 403);
    }

    public function render()
    {
        $families = ServiceFamily::query()
            ->with(['modules' => fn ($query) => $query->withCount('offerings')->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return view('livewire.catalog.index', [
            'families' => $families,
            'canCreateRequests' => auth()->user()->can('solicitudes.crear'),
        ]);
    }
}
