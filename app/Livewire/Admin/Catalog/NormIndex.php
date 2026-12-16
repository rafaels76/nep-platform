<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\Norm;
use App\Models\NormClause;
use App\Models\NormEdition;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class NormIndex extends Component
{
    public string $normCode = '';

    public string $normName = '';

    public string $editionNormId = '';

    public string $editionLabel = '';

    public string $editionYear = '';

    public string $clauseEditionId = '';

    public string $clauseCode = '';

    public string $clauseTitle = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('catalogo.gestionar'), 403);

        $this->editionNormId = Norm::orderBy('code')->value('id') ?? '';
        $this->clauseEditionId = NormEdition::orderBy('norm_id')->orderByDesc('year')->value('id') ?? '';
    }

    public function addNorm(): void
    {
        $data = $this->validate([
            'normCode' => [
                'required', 'string', 'max:50',
                Rule::unique('norms', 'code')->whereNull('deleted_at'),
            ],
            'normName' => ['required', 'string', 'max:255'],
        ]);

        $norm = Norm::create([
            'code' => trim($data['normCode']),
            'name' => trim($data['normName']),
            'is_active' => true,
        ]);

        $this->editionNormId = $this->editionNormId ?: $norm->id;
        $this->reset(['normCode', 'normName']);

        session()->flash('status', 'Norma creada correctamente.');
    }

    public function addEdition(): void
    {
        $data = $this->validate([
            'editionNormId' => ['required', Rule::exists('norms', 'id')->whereNull('deleted_at')],
            'editionLabel' => [
                'required', 'string', 'max:100',
                Rule::unique('norm_editions', 'label')
                    ->where(fn ($query) => $query->where('norm_id', $this->editionNormId))
                    ->whereNull('deleted_at'),
            ],
            'editionYear' => ['nullable', 'integer', 'min:1900', 'max:2100'],
        ]);

        $edition = NormEdition::create([
            'norm_id' => $data['editionNormId'],
            'label' => trim($data['editionLabel']),
            'year' => $data['editionYear'] ?: null,
            'is_active' => true,
        ]);

        $this->clauseEditionId = $this->clauseEditionId ?: $edition->id;
        $this->reset(['editionLabel', 'editionYear']);

        session()->flash('status', 'Edición creada correctamente.');
    }

    public function addClause(): void
    {
        $data = $this->validate([
            'clauseEditionId' => ['required', Rule::exists('norm_editions', 'id')->whereNull('deleted_at')],
            'clauseCode' => [
                'required', 'string', 'max:30',
                Rule::unique('norm_clauses', 'code')
                    ->where(fn ($query) => $query->where('norm_edition_id', $this->clauseEditionId))
                    ->whereNull('deleted_at'),
            ],
            'clauseTitle' => ['required', 'string', 'max:255'],
        ]);

        $nextOrder = (int) NormClause::where('norm_edition_id', $data['clauseEditionId'])->max('sort_order') + 1;

        NormClause::create([
            'norm_edition_id' => $data['clauseEditionId'],
            'code' => trim($data['clauseCode']),
            'title' => trim($data['clauseTitle']),
            'sort_order' => $nextOrder,
        ]);

        $this->reset(['clauseCode', 'clauseTitle']);

        session()->flash('status', 'Cláusula creada correctamente.');
    }

    public function toggleNorm(string $normId): void
    {
        $norm = Norm::findOrFail($normId);
        $norm->update(['is_active' => ! $norm->is_active]);

        session()->flash('status', 'Estado de la norma actualizado.');
    }

    public function toggleEdition(string $editionId): void
    {
        $edition = NormEdition::findOrFail($editionId);
        $edition->update(['is_active' => ! $edition->is_active]);

        session()->flash('status', 'Estado de la edición actualizado.');
    }

    public function toggleClause(string $clauseId): void
    {
        $clause = NormClause::findOrFail($clauseId);
        $clause->update(['is_active' => ! $clause->is_active]);

        session()->flash('status', 'Estado de la cláusula actualizado.');
    }

    public function render()
    {
        $norms = Norm::query()
            ->with(['editions' => fn ($query) => $query->orderByDesc('year')->with('clauses')])
            ->orderBy('code')
            ->get();

        return view('livewire.admin.catalog.norm-index', [
            'norms' => $norms,
            'allEditions' => NormEdition::with('norm')->orderBy('norm_id')->orderByDesc('year')->get(),
        ]);
    }
}
