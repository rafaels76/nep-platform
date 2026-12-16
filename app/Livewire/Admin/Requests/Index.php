<?php

namespace App\Livewire\Admin\Requests;

use App\Enums\ServiceRequestStatus;
use App\Models\Company;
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

    #[Url(as: 'empresa')]
    public string $companyId = '';

    #[Url(as: 'q')]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('solicitudes.gestionar'), 403);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedCompanyId(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $status = array_key_exists($this->status, ServiceRequestStatus::options())
            ? $this->status
            : '';

        $term = trim($this->search);

        $requests = ServiceRequest::query()
            ->with(['company', 'creator'])
            ->withCount('selections')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($this->companyId !== '', fn ($query) => $query->where('company_id', $this->companyId))
            ->when($term !== '', fn ($query) => $query->where(function ($q) use ($term) {
                $q->where('reference', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")
                    ->orWhere('free_text', 'like', "%{$term}%")
                    ->orWhereHas('company', fn ($companyQuery) => $companyQuery->where('name', 'like', "%{$term}%"));
            }))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.requests.index', [
            'requests' => $requests,
            'statusOptions' => ServiceRequestStatus::options(),
            'companies' => Company::orderBy('name')->get(['id', 'name']),
            'hasFilters' => $status !== '' || $this->companyId !== '' || $term !== '',
        ]);
    }
}
