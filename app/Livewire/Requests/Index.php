<?php

namespace App\Livewire\Requests;

use App\Enums\ServiceRequestStatus;
use App\Models\ServiceRequest;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'estado')]
    public string $status = '';

    #[Url(as: 'q')]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('solicitudes.ver'), 403);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();
        $company = $user->activeCompany();

        $status = array_key_exists($this->status, ServiceRequestStatus::options())
            ? $this->status
            : '';

        $term = trim($this->search);

        $requests = ServiceRequest::query()
            ->with(['company', 'creator'])
            ->withCount('selections')
            ->visibleTo($user, $company)
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($term !== '', fn ($query) => $query->where(function ($q) use ($term) {
                $q->where('reference', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")
                    ->orWhere('free_text', 'like', "%{$term}%");
            }))
            ->latest()
            ->paginate(10);

        return view('livewire.requests.index', [
            'requests' => $requests,
            'company' => $company,
            'statusOptions' => ServiceRequestStatus::options(),
            'hasFilters' => $status !== '' || $term !== '',
        ]);
    }
}
