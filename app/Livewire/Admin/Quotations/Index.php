<?php

namespace App\Livewire\Admin\Quotations;

use App\Enums\QuotationStatus;
use App\Enums\ServiceRequestStatus;
use App\Models\Company;
use App\Models\ServiceQuotation;
use App\Models\ServiceRequest;
use App\Services\CreateQuotationFromServiceRequest;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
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

    public string $requestId = '';

    public function mount(): void
    {
        $user = auth()->user();

        abort_unless(
            $user->isInternalStaff()
            || $user->can('cotizaciones.gestionar')
            || $user->can('cotizaciones.crear')
            || $user->can('cotizaciones.aprobar')
            || $user->can('cotizaciones.emitir'),
            403
        );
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

    public function startQuotation(CreateQuotationFromServiceRequest $service)
    {
        abort_unless(auth()->user()->can('cotizaciones.crear') || auth()->user()->can('cotizaciones.gestionar'), 403);

        $this->validate([
            'requestId' => ['required', 'string', 'exists:service_requests,id'],
        ], [
            'requestId.required' => 'Selecciona una solicitud para iniciar la cotización.',
            'requestId.exists' => 'La solicitud seleccionada no existe.',
        ]);

        try {
            $quotation = $service->handle(
                ServiceRequest::findOrFail($this->requestId),
                auth()->user()
            );
        } catch (AuthorizationException $exception) {
            $this->addError('requestId', $exception->getMessage());

            return null;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError('requestId', $message);
                }
            }

            return null;
        }

        session()->flash('status', 'Expediente de cotización OP03 abierto.');

        return redirect()->route('admin.cotizaciones.show', $quotation);
    }

    public function render()
    {
        $status = array_key_exists($this->status, QuotationStatus::options()) ? $this->status : '';
        $term = trim($this->search);

        $quotations = ServiceQuotation::query()
            ->visibleTo(auth()->user())
            ->with(['company', 'serviceRequest', 'creator'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($this->companyId !== '', fn ($query) => $query->where('company_id', $this->companyId))
            ->when($term !== '', fn ($query) => $query->where(function ($q) use ($term) {
                $q->where('reference', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")
                    ->orWhereHas('company', fn ($companyQuery) => $companyQuery->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('serviceRequest', fn ($requestQuery) => $requestQuery->where('reference', 'like', "%{$term}%"));
            }))
            ->latest()
            ->paginate(15);

        $canManage = auth()->user()->can('cotizaciones.gestionar') || auth()->user()->can('cotizaciones.crear');

        $pendingRequests = $canManage
            ? ServiceRequest::query()
                ->with(['company', 'creator'])
                ->whereIn('status', [
                    ServiceRequestStatus::Recibido->value,
                    ServiceRequestStatus::EnRevision->value,
                    ServiceRequestStatus::Clasificado->value,
                ])
                ->whereDoesntHave('quotations')
                ->latest()
                ->limit(50)
                ->get()
            : collect();

        return view('livewire.admin.quotations.index', [
            'quotations' => $quotations,
            'statusOptions' => QuotationStatus::options(),
            'companies' => Company::orderBy('name')->get(['id', 'name']),
            'hasFilters' => $status !== '' || $this->companyId !== '' || $term !== '',
            'pendingRequests' => $pendingRequests,
            'canManage' => $canManage,
        ]);
    }
}
