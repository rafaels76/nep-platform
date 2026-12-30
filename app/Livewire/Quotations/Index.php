<?php

namespace App\Livewire\Quotations;

use App\Enums\QuotationStatus;
use App\Models\ServiceQuotation;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('cotizaciones.ver'), 403);
    }

    public function render()
    {
        $visibleStatuses = collect(QuotationStatus::cases())
            ->filter(fn (QuotationStatus $status) => $status->isVisibleToClient())
            ->map(fn (QuotationStatus $status) => $status->value)
            ->all();

        $quotations = ServiceQuotation::query()
            ->visibleTo(auth()->user())
            ->whereIn('status', $visibleStatuses)
            ->with(['company', 'serviceRequest', 'creator'])
            ->latest()
            ->paginate(15);

        return view('livewire.quotations.index', [
            'quotations' => $quotations,
        ]);
    }
}
