<?php

namespace App\Livewire\Cases;

use App\Enums\CaseStatus;
use App\Models\CaseAttachment;
use App\Models\OperationalCase;
use App\Models\User;
use App\Orchestration\OrchestrationEngine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.app')]
class Show extends Component
{
    use WithFileUploads;

    public string $caseId;

    /** @var array<int, mixed> */
    public array $attachments = [];

    public function mount(string $caseId): void
    {
        abort_unless(auth()->user()->can('casos.ver'), 403);

        $this->caseId = $caseId;
        $this->findCase(); // 404 si no existe o no es visible para este usuario
    }

    public function assign(?string $specialistId, OrchestrationEngine $engine): void
    {
        abort_unless($this->canAssign(), 403);

        if (! $specialistId) {
            return;
        }

        $engine->assign($this->findCase(), User::findOrFail($specialistId));

        session()->flash('status', 'Caso asignado correctamente.');
    }

    public function transition(string $to, OrchestrationEngine $engine): void
    {
        abort_unless(auth()->user()->can('casos.gestionar'), 403);

        $engine->transition($this->findCase(), CaseStatus::from($to));

        session()->flash('status', 'Estado actualizado correctamente.');
    }

    public function uploadAttachments(): void
    {
        $case = $this->findCase();

        abort_unless($this->canUploadAttachments($case), 403);

        $this->resetValidation();
        $this->validate();

        foreach ($this->attachments as $file) {
            /** @var UploadedFile $file */
            $path = $file->store('case-attachments/'.$case->id, 'local');

            $case->attachments()->create([
                'uploaded_by' => auth()->id(),
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
            ]);

            activity('case_attachments')
                ->performedOn($case)
                ->causedBy(auth()->user())
                ->event('attachment_uploaded')
                ->withProperties(['file' => $file->getClientOriginalName()])
                ->log('Archivo adjuntado al caso');
        }

        $this->reset('attachments');

        session()->flash('status', 'Archivo(s) adjuntado(s) correctamente.');
    }

    public function removeAttachment(string $attachmentId): void
    {
        $case = $this->findCase();

        abort_unless($this->canUploadAttachments($case), 403);

        $attachment = $case->attachments()->findOrFail($attachmentId);

        abort_unless($this->canDeleteAttachment($attachment), 403);

        Storage::disk('local')->delete($attachment->path);
        $attachment->delete();

        activity('case_attachments')
            ->performedOn($case)
            ->causedBy(auth()->user())
            ->event('attachment_deleted')
            ->withProperties(['file' => $attachment->original_name])
            ->log('Archivo eliminado del caso');

        session()->flash('status', 'Archivo eliminado correctamente.');
    }

    protected function rules(): array
    {
        return [
            'attachments' => ['array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp,zip'],
        ];
    }

    protected function messages(): array
    {
        return [
            'attachments.max' => 'Puedes adjuntar como máximo 5 archivos por carga.',
            'attachments.*.max' => 'Cada archivo debe pesar como máximo 10 MB.',
            'attachments.*.mimes' => 'Formato no permitido. Usa PDF, Word, Excel, imágenes o ZIP.',
        ];
    }

    protected function canUploadAttachments(OperationalCase $case): bool
    {
        return $case->status !== CaseStatus::Cerrado
            && auth()->user()->can('casos.gestionar');
    }

    protected function canDeleteAttachment(CaseAttachment $attachment): bool
    {
        return auth()->user()->isAdmin()
            || $attachment->uploaded_by === auth()->id();
    }

    protected function findCase(): OperationalCase
    {
        $company = auth()->user()->activeCompany();

        abort_unless($company, 404);

        return OperationalCase::with(['company', 'creator', 'assignee', 'attachments.uploader'])
            ->where('company_id', $company->id)
            ->when(
                auth()->user()->type === 'specialist',
                fn ($q) => $q->where('assigned_to', auth()->id())
            )
            ->findOrFail($this->caseId);
    }

    protected function canAssign(): bool
    {
        return auth()->user()->type !== 'specialist'
            && auth()->user()->can('casos.gestionar');
    }

    /**
     * Historial cronológico del caso a partir del log de actividad.
     */
    protected function timeline(OperationalCase $case): Collection
    {
        $activities = Activity::query()
            ->where('subject_type', OperationalCase::class)
            ->where('subject_id', $case->id)
            ->with('causer')
            ->orderBy('id')
            ->get();

        $hasOrchestration = $activities->contains('log_name', 'orchestration');

        // Nombres de los usuarios que aparecen en cambios de asignación
        $userIds = $activities
            ->flatMap(function ($activity) {
                $props = $activity->properties->toArray();

                return [data_get($props, 'attributes.assigned_to'), data_get($props, 'old.assigned_to')];
            })
            ->filter()
            ->unique()
            ->values();

        $names = User::whereIn('id', $userIds)->pluck('name', 'id');

        $entries = collect();

        foreach ($activities as $activity) {
            $props = $activity->properties->toArray();
            $base = [
                'at' => $activity->created_at,
                'who' => $activity->causer?->name ?? 'Sistema',
            ];

            if ($activity->log_name === 'case_attachments') {
                $entries->push($base + [
                    'title' => $activity->event === 'attachment_deleted'
                        ? 'Archivo eliminado'
                        : 'Archivo adjuntado',
                    'detail' => data_get($props, 'file'),
                ]);

                continue;
            }

            if ($activity->log_name === 'orchestration') {
                $entries->push($base + [
                    'title' => 'Caso creado',
                    'detail' => 'Canal: '.($props['channel'] ?? 'web')
                        .' · Decisión del Motor: '.str_replace('_', ' ', $props['decision'] ?? 'sin dato'),
                ]);

                continue;
            }

            if ($activity->event === 'created') {
                if (! $hasOrchestration) {
                    $entries->push($base + ['title' => 'Caso creado', 'detail' => null]);
                }

                continue;
            }

            if ($activity->event === 'updated') {
                $old = $props['old'] ?? [];

                foreach ($props['attributes'] ?? [] as $field => $value) {
                    $entries->push($base + $this->describeChange($field, $old[$field] ?? null, $value, $names));
                }

                continue;
            }

            if ($activity->event === 'deleted') {
                $entries->push($base + ['title' => 'Caso eliminado', 'detail' => null]);
            }
        }

        return $entries;
    }

    protected function describeChange(string $field, mixed $old, mixed $new, Collection $names): array
    {
        return match ($field) {
            'status' => [
                'title' => 'Cambio de estado',
                'detail' => $this->statusLabel($old).' → '.$this->statusLabel($new),
            ],
            'assigned_to' => [
                'title' => $new ? 'Caso asignado' : 'Asignación retirada',
                'detail' => $new
                    ? ($old ? ($names->get($old) ?? "Usuario #{$old}").' → ' : '').($names->get($new) ?? "Usuario #{$new}")
                    : null,
            ],
            'title' => ['title' => 'Título modificado', 'detail' => "{$old} → {$new}"],
            'type' => ['title' => 'Tipo modificado', 'detail' => "{$old} → {$new}"],
            default => ['title' => "Campo «{$field}» modificado", 'detail' => null],
        };
    }

    protected function statusLabel(mixed $value): string
    {
        return CaseStatus::tryFrom((string) $value)?->label() ?? ($value ?: '—');
    }

    public function render()
    {
        $case = $this->findCase();

        $specialists = $this->canAssign()
            ? $case->company->users()
                ->where('users.type', 'specialist')
                ->where('users.status', 'active')
                ->orderBy('users.name')
                ->get()
            : collect();

        return view('livewire.cases.show', [
            'case' => $case,
            'timeline' => $this->timeline($case),
            'specialists' => $specialists,
            'canAssign' => $this->canAssign(),
            'canUploadAttachments' => $this->canUploadAttachments($case),
            'deletableAttachmentIds' => $case->attachments
                ->filter(fn (CaseAttachment $attachment) => $this->canDeleteAttachment($attachment))
                ->pluck('id')
                ->all(),
        ]);
    }
}
