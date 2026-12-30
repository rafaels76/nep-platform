<?php

namespace App\Livewire\Admin\Requests;

use App\Enums\ServiceRequestStatus;
use App\Models\ServiceRequest;
use App\Services\ConvertServiceRequestToCase;
use App\Services\CreateQuotationFromServiceRequest;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public ServiceRequest $serviceRequest;

    public string $reason = '';

    public string $conversionTitle = '';

    public string $conversionDescription = '';

    public function mount(ServiceRequest $serviceRequest): void
    {
        abort_unless(auth()->user()->can('solicitudes.gestionar'), 403);

        $this->serviceRequest = $serviceRequest->load([
            'company',
            'creator',
            'reviewer',
            'selections',
            'attachments',
            'convertedCase',
            'quotations.creator',
            'latestQuotation',
            'contract',
            'activities' => fn ($query) => $query->with('causer')->latest(),
        ]);

        $this->conversionTitle = $serviceRequest->title;
        $this->conversionDescription = $serviceRequest->free_text ?? '';
    }

    public function startQuotation(CreateQuotationFromServiceRequest $service)
    {
        abort_unless(auth()->user()->can('cotizaciones.crear') || auth()->user()->can('cotizaciones.gestionar'), 403);

        try {
            $quotation = $service->handle($this->serviceRequest, auth()->user());
        } catch (AuthorizationException $exception) {
            $this->addError('quotation', $exception->getMessage());

            return null;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return null;
        }

        session()->flash('status', 'Expediente de cotización OP03 abierto.');

        return redirect()->route('admin.cotizaciones.show', $quotation);
    }

    public function markUnderReview(): void
    {
        $this->moveTo(ServiceRequestStatus::EnRevision, 'La solicitud quedó en revisión.');
    }

    public function classify(): void
    {
        $this->moveTo(ServiceRequestStatus::Clasificado, 'La solicitud quedó clasificada.');
    }

    public function discard(): void
    {
        $this->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ], [
            'reason.required' => 'Indica el motivo para descartar la solicitud.',
        ]);

        if (! $this->serviceRequest->status->canTransitionTo(ServiceRequestStatus::Descartado)) {
            $this->addError('status', 'Esta solicitud ya no puede descartarse.');
            return;
        }

        $this->serviceRequest->update([
            'status' => ServiceRequestStatus::Descartado,
            'status_reason' => $this->reason,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $this->serviceRequest->refresh();
        $this->reason = '';

        session()->flash('status', 'Solicitud descartada. No se creó ningún caso.');
    }

    public function convert(ConvertServiceRequestToCase $service)
    {
        abort_unless(auth()->user()->can('solicitudes.gestionar'), 403);

        $this->validate([
            'conversionTitle' => ['required', 'string', 'max:255'],
            'conversionDescription' => ['nullable', 'string', 'max:10000'],
        ]);

        if (! $this->serviceRequest->canBeConverted()) {
            $this->addError('conversion', 'Esta solicitud no puede convertirse en caso.');
            return;
        }

        try {
            $case = $service->handle(
                $this->serviceRequest,
                auth()->user(),
                $this->conversionTitle,
                $this->conversionDescription
            );
        } catch (AuthorizationException $exception) {
            $this->addError('conversion', $exception->getMessage());
            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        // El caso pertenece a la empresa de la solicitud: se activa esa empresa
        // para que el redireccionamiento y el listado de Casos lo muestren.
        session()->put('active_company_id', $this->serviceRequest->company_id);

        session()->flash('status', 'Solicitud convertida en Caso Operacional.');

        return redirect()->route('casos.show', $case);
    }

    protected function moveTo(ServiceRequestStatus $status, string $message): void
    {
        if (! $this->serviceRequest->status->canTransitionTo($status)) {
            $this->addError('status', 'La solicitud no permite esa transición de estado.');
            return;
        }

        $this->serviceRequest->update([
            'status' => $status,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $this->serviceRequest->refresh();

        session()->flash('status', $message);
    }

    public function render()
    {
        return view('livewire.admin.requests.show', [
            'statusOptions' => ServiceRequestStatus::options(),
        ]);
    }
}
