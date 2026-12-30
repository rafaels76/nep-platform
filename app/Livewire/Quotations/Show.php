<?php

namespace App\Livewire\Quotations;

use App\Enums\QuotationStatus;
use App\Models\ServiceQuotation;
use App\Services\QuotationWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Show extends Component
{
    use WithFileUploads;

    public ServiceQuotation $quotation;

    public string $acceptedByName = '';

    public string $acceptedByPosition = '';

    public bool $acceptAuthority = false;

    public string $comments = '';

    public string $startsAt = '';

    public $evidence = null;

    public function mount(ServiceQuotation $quotation): void
    {
        $this->quotation = $quotation->load([
            'company',
            'serviceRequest',
            'professionalLines',
            'costs',
            'deliverables',
            'milestones',
            'approvals.user',
            'acceptances.user',
            'creator',
            'approver',
            'issuer',
            'contract',
        ]);

        abort_unless(auth()->user()->can('view', $this->quotation), 403);

        if (! auth()->user()->isInternalStaff() && ! $this->quotation->status->isVisibleToClient()) {
            abort(404);
        }

        $this->acceptedByName = auth()->user()->name;
    }

    public function accept(QuotationWorkflow $workflow): void
    {
        $this->validate($this->rules(true), $this->messages(true));

        $this->runDecision(
            fn () => $workflow->accept($this->quotation, auth()->user(), [
                'accepted_by_name' => $this->acceptedByName,
                'accepted_by_position' => $this->acceptedByPosition,
                'accept_authority' => $this->acceptAuthority,
                'comments' => $this->comments ?: null,
                'starts_at' => $this->startsAt ?: null,
            ], $this->evidence),
            'Oferta aceptada. Se registró la aceptación y el contrato asociado.'
        );
    }

    public function reject(QuotationWorkflow $workflow): void
    {
        $this->validate($this->rules(false), $this->messages(false));

        $this->runDecision(
            fn () => $workflow->rejectByClient($this->quotation, auth()->user(), [
                'accepted_by_name' => $this->acceptedByName,
                'accepted_by_position' => $this->acceptedByPosition ?: null,
                'comments' => $this->comments,
            ], $this->evidence),
            'Rechazo registrado.'
        );
    }

    public function requestChanges(QuotationWorkflow $workflow): void
    {
        $this->validate($this->rules(false), $this->messages(false));

        $this->runDecision(
            fn () => $workflow->requestChanges($this->quotation, auth()->user(), [
                'accepted_by_name' => $this->acceptedByName,
                'accepted_by_position' => $this->acceptedByPosition ?: null,
                'comments' => $this->comments,
            ], $this->evidence),
            'Solicitud de cambios registrada. OP03 preparará una nueva versión.'
        );
    }

    protected function runDecision(callable $action, string $successMessage): void
    {
        try {
            $this->quotation = $action();
        } catch (AuthorizationException $exception) {
            $this->addError('decision', $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError('decision', $message);
                }
            }

            return;
        }

        $this->reset('acceptedByPosition', 'acceptAuthority', 'comments', 'startsAt', 'evidence');
        $this->acceptedByName = auth()->user()->name;
        session()->flash('status', $successMessage);
    }

    protected function rules(bool $accepting): array
    {
        $rules = [
            'acceptedByName' => ['required', 'string', 'max:255'],
            'acceptedByPosition' => [$accepting ? 'required' : 'nullable', 'string', 'max:255'],
            'comments' => [$accepting ? 'nullable' : 'required', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,jpg,jpeg,png'],
            'startsAt' => ['nullable', 'date'],
        ];

        if ($accepting) {
            $rules['acceptAuthority'] = ['accepted'];
        }

        return $rules;
    }

    protected function messages(bool $accepting): array
    {
        return [
            'acceptedByName.required' => 'Indica el nombre del representante.',
            'acceptedByPosition.required' => 'Indica el cargo del representante.',
            'comments.required' => $accepting ? 'Indica el motivo.' : 'Describe el motivo o los cambios solicitados.',
            'acceptAuthority.accepted' => 'Confirma que tienes facultades para decidir en nombre de la empresa.',
            'evidence.max' => 'El archivo de evidencia debe pesar como máximo 10 MB.',
            'evidence.mimes' => 'La evidencia debe ser PDF, Word o imagen.',
        ];
    }

    public function render()
    {
        $this->quotation->refresh()->load([
            'company',
            'serviceRequest',
            'professionalLines',
            'costs',
            'deliverables',
            'milestones',
            'approvals.user',
            'acceptances.user',
            'creator',
            'approver',
            'issuer',
            'contract',
        ]);

        $user = auth()->user();
        $canDecide = $user->can('accept', $this->quotation)
            && $this->quotation->status === QuotationStatus::Emitida
            && ! $this->quotation->isExpired();

        return view('livewire.quotations.show', [
            'canDecide' => $canDecide,
        ]);
    }
}
