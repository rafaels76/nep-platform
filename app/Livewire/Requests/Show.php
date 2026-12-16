<?php

namespace App\Livewire\Requests;

use App\Models\ServiceRequest;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public ServiceRequest $serviceRequest;

    public function mount(ServiceRequest $serviceRequest): void
    {
        $this->authorize('view', $serviceRequest);

        $this->serviceRequest = $serviceRequest->load([
            'company',
            'creator',
            'reviewer',
            'selections',
            'attachments',
            'convertedCase',
            'activities' => fn ($query) => $query->with('causer')->latest(),
        ]);
    }

    public function render()
    {
        return view('livewire.requests.show');
    }
}
