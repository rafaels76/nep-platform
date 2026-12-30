<?php

namespace App\Livewire\Admin\Quotations;

use App\Models\RateParameter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Parameters extends Component
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('tarifas.ver'), 403);
        $this->loadRows();
    }

    public function loadRows(): void
    {
        $this->rows = RateParameter::query()
            ->orderBy('version')
            ->orderBy('code')
            ->get()
            ->map(fn (RateParameter $parameter) => [
                'id' => $parameter->id,
                'code' => $parameter->code,
                'label' => $parameter->label,
                'version' => $parameter->version,
                'honorario_usd_hh' => $parameter->honorario_usd_hh !== null ? (float) $parameter->honorario_usd_hh : '',
                'tarifa_usd_hh' => $parameter->tarifa_usd_hh !== null ? (float) $parameter->tarifa_usd_hh : '',
                'percentage_pct' => $parameter->percentage !== null ? round((float) $parameter->percentage * 100, 4) : '',
                'currency' => $parameter->currency,
                'status' => $parameter->status,
                'source' => $parameter->source,
            ])
            ->all();
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('tarifas.gestionar'), 403);

        $this->validate([
            'rows.*.honorario_usd_hh' => ['nullable', 'numeric', 'min:0'],
            'rows.*.tarifa_usd_hh' => ['nullable', 'numeric', 'min:0'],
            'rows.*.percentage_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rows.*.status' => ['required', 'in:referencia,vigente,no_autorizado'],
        ]);

        foreach ($this->rows as $row) {
            $parameter = RateParameter::find($row['id']);

            if (! $parameter) {
                continue;
            }

            $parameter->update([
                'honorario_usd_hh' => $row['honorario_usd_hh'] === '' ? null : $row['honorario_usd_hh'],
                'tarifa_usd_hh' => $row['tarifa_usd_hh'] === '' ? null : $row['tarifa_usd_hh'],
                'percentage' => $row['percentage_pct'] === '' ? null : ((float) $row['percentage_pct'] / 100),
                'status' => $row['status'],
            ]);
        }

        $this->loadRows();
        session()->flash('status', 'Parámetros económicos actualizados. Las cotizaciones existentes conservan su copia congelada.');
    }

    public function render()
    {
        return view('livewire.admin.quotations.parameters', [
            'statuses' => RateParameter::STATUSES,
            'canManage' => auth()->user()->can('tarifas.gestionar'),
        ]);
    }
}
