<?php

namespace App\Services;

use App\Enums\ServiceRequestStatus;
use App\Models\CatalogOption;
use App\Models\Company;
use App\Models\Norm;
use App\Models\NormClause;
use App\Models\NormEdition;
use App\Models\ServiceModule;
use App\Models\ServiceOffering;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubmitServiceRequest
{
    public const MAX_ATTACHMENTS = 5;

    public const MAX_ATTACHMENT_KB = 10240;

    public const ALLOWED_ATTACHMENT_MIMES = [
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'jpg',
        'jpeg',
        'png',
        'webp',
        'zip',
    ];

    /**
     * Registra una solicitud confirmada. No crea Caso, contrato, precio
     * ni asignación: la conversión es una decisión posterior de OP04.
     */
    public function handle(User $user, Company $company, ServiceModule $module, array $data): ServiceRequest
    {
        $this->assertCanSubmit($user, $company);

        $selections = collect($data['selections'] ?? [])
            ->map(fn (array $selection) => [
                'offering_id' => (string) ($selection['offering_id'] ?? ''),
                'details' => $this->nullableTrim($selection['details'] ?? null),
            ])
            ->filter(fn (array $selection) => $selection['offering_id'] !== '')
            ->unique('offering_id')
            ->values();

        $freeText = $this->nullableTrim($data['free_text'] ?? null);
        $filters = $data['filters'] ?? [];
        $attachments = array_values(array_filter($data['attachments'] ?? []));

        if ($freeText === null && $selections->isEmpty()) {
            throw ValidationException::withMessages([
                'free_text' => 'Describe tu necesidad o selecciona al menos un servicio.',
            ]);
        }

        $offerings = $this->resolveOfferings($module, $selections->pluck('offering_id')->all());
        $filterSnapshot = $this->resolveFilters($filters);

        $this->validateAttachments($attachments);

        $requestHash = $this->requestHash($user, $company, $module, $freeText, $selections, $filterSnapshot, $attachments);

        $existing = ServiceRequest::query()
            ->where('company_id', $company->id)
            ->where('created_by', $user->id)
            ->where('request_hash', $requestHash)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->latest()
            ->first();

        if ($existing) {
            return $existing->load(['selections', 'attachments']);
        }

        return DB::transaction(function () use (
            $user,
            $company,
            $module,
            $selections,
            $offerings,
            $freeText,
            $filters,
            $filterSnapshot,
            $attachments,
            $requestHash
        ) {
            $request = ServiceRequest::create([
                'company_id' => $company->id,
                'created_by' => $user->id,
                'reference' => $this->nextReference(),
                'title' => $this->titleFor($module, $offerings, $freeText),
                'status' => ServiceRequestStatus::Recibido,
                'free_text' => $freeText,
                'filters' => $filterSnapshot,
                'request_hash' => $requestHash,
                'snapshot' => [
                    'submitted_at' => now()->toIso8601String(),
                    'company' => [
                        'id' => $company->id,
                        'name' => $company->name,
                        'tax_id' => $company->tax_id,
                    ],
                    'requester' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                    'family' => [
                        'code' => $module->family->code,
                        'name' => $module->family->name,
                    ],
                    'module' => [
                        'code' => $module->code,
                        'name' => $module->name,
                    ],
                    'filters' => $filterSnapshot,
                    'selection_count' => $offerings->count(),
                ],
            ]);

            foreach ($selections as $selection) {
                /** @var ServiceOffering $offering */
                $offering = $offerings->get($selection['offering_id']);

                $request->selections()->create([
                    'service_offering_id' => $offering->id,
                    'family_code' => $module->family->code,
                    'family_name' => $module->family->name,
                    'module_code' => $module->code,
                    'module_name' => $module->name,
                    'component_code' => $offering->component?->code,
                    'component_name' => $offering->component?->name,
                    'service_code' => $offering->code,
                    'service_name' => $offering->name,
                    'scope' => $filterSnapshot['scope'],
                    'norm_code' => data_get($filterSnapshot, 'norm.code'),
                    'norm_name' => data_get($filterSnapshot, 'norm.name'),
                    'edition_label' => data_get($filterSnapshot, 'edition.label'),
                    'clause_code' => data_get($filterSnapshot, 'clause.code'),
                    'clause_title' => data_get($filterSnapshot, 'clause.title'),
                    'assistance_type' => $filterSnapshot['assistance_type'],
                    'document_class' => $filterSnapshot['document_class'],
                    'details' => $selection['details'],
                    'snapshot' => [
                        'family' => ['code' => $module->family->code, 'name' => $module->family->name],
                        'module' => ['code' => $module->code, 'name' => $module->name],
                        'component' => $offering->component ? [
                            'code' => $offering->component->code,
                            'name' => $offering->component->name,
                        ] : null,
                        'offering' => [
                            'id' => $offering->id,
                            'code' => $offering->code,
                            'name' => $offering->name,
                            'description' => $offering->description,
                            'is_other' => $offering->is_other,
                        ],
                        'filters' => $filterSnapshot,
                        'details' => $selection['details'],
                    ],
                ]);
            }

            foreach ($attachments as $file) {
                /** @var UploadedFile $file */
                $path = $file->store('service-requests/'.$request->id, 'local');

                $request->attachments()->create([
                    'uploaded_by' => $user->id,
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                    'size' => $file->getSize() ?: 0,
                ]);
            }

            activity('service_request')
                ->performedOn($request)
                ->causedBy($user)
                ->withProperties([
                    'reference' => $request->reference,
                    'company_id' => $company->id,
                    'module' => $module->code,
                    'selection_count' => $offerings->count(),
                    'channel' => 'catalogo_web',
                ])
                ->log('Solicitud confirmada desde el catálogo');

            return $request->load(['selections', 'attachments']);
        });
    }

    protected function assertCanSubmit(User $user, Company $company): void
    {
        if ($user->isDisabled()) {
            throw new AuthorizationException('El usuario está deshabilitado.');
        }

        if (! $user->can('solicitudes.crear')) {
            throw new AuthorizationException('No tienes permiso para enviar solicitudes.');
        }

        if ($company->status !== 'active') {
            throw new AuthorizationException('La empresa debe estar activa para enviar solicitudes.');
        }

        if (! $user->isAdmin() && ! $company->users()->whereKey($user->id)->exists()) {
            throw new AuthorizationException('El usuario no pertenece a esta empresa.');
        }
    }

    /**
     * @param  array<int, string>  $offeringIds
     * @return \Illuminate\Support\Collection<string, ServiceOffering>
     */
    protected function resolveOfferings(ServiceModule $module, array $offeringIds): \Illuminate\Support\Collection
    {
        $offeringIds = array_values(array_unique(array_filter($offeringIds)));

        $offerings = ServiceOffering::query()
            ->with(['component'])
            ->whereIn('id', $offeringIds)
            ->where('service_module_id', $module->id)
            ->where('is_available', true)
            ->get()
            ->keyBy('id');

        if ($offerings->count() !== count($offeringIds)) {
            throw ValidationException::withMessages([
                'selected' => 'Uno o varios servicios seleccionados no están disponibles en este módulo.',
            ]);
        }

        return $offerings;
    }

    protected function resolveFilters(array $filters): array
    {
        $scope = $this->validOptionCode('alcance', $filters['scope'] ?? null);
        $assistance = $this->validOptionCode('tipo_asistencia', $filters['assistance_type'] ?? null);
        $documentClass = $this->validOptionCode('clase_documento', $filters['document_class'] ?? null);

        $norm = null;
        $edition = null;
        $clause = null;

        if (! empty($filters['norm_id'])) {
            $norm = Norm::find($filters['norm_id']);

            if (! $norm) {
                throw ValidationException::withMessages(['norm_id' => 'La norma seleccionada no existe.']);
            }
        }

        if (! empty($filters['edition_id'])) {
            $edition = NormEdition::find($filters['edition_id']);

            if (! $edition || ($norm && $edition->norm_id !== $norm->id)) {
                throw ValidationException::withMessages(['edition_id' => 'La edición no corresponde a la norma seleccionada.']);
            }

            $norm ??= $edition->norm;
        }

        if (! empty($filters['clause_id'])) {
            $clause = NormClause::find($filters['clause_id']);

            if (! $clause || ($edition && $clause->norm_edition_id !== $edition->id)) {
                throw ValidationException::withMessages(['clause_id' => 'La cláusula no corresponde a la edición seleccionada.']);
            }

            $edition ??= $clause->edition;
            $norm ??= $edition?->norm;
        }

        return [
            'scope' => $scope,
            'scope_label' => CatalogOption::labelFor('alcance', $scope),
            'norm' => $norm ? ['id' => $norm->id, 'code' => $norm->code, 'name' => $norm->name] : null,
            'edition' => $edition ? ['id' => $edition->id, 'label' => $edition->label, 'year' => $edition->year] : null,
            'clause' => $clause ? ['id' => $clause->id, 'code' => $clause->code, 'title' => $clause->title] : null,
            'assistance_type' => $assistance,
            'assistance_type_label' => CatalogOption::labelFor('tipo_asistencia', $assistance),
            'document_class' => $documentClass,
            'document_class_label' => CatalogOption::labelFor('clase_documento', $documentClass),
        ];
    }

    protected function validOptionCode(string $type, ?string $code): ?string
    {
        $code = $this->nullableTrim($code);

        if ($code === null) {
            return null;
        }

        $exists = CatalogOption::query()
            ->ofType($type)
            ->where('code', $code)
            ->where('is_active', true)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                $type => 'La opción seleccionada no es válida.',
            ]);
        }

        return $code;
    }

    /**
     * @param  array<int, UploadedFile>  $attachments
     */
    protected function validateAttachments(array $attachments): void
    {
        if (count($attachments) > self::MAX_ATTACHMENTS) {
            throw ValidationException::withMessages([
                'attachments' => 'Puedes adjuntar como máximo '.self::MAX_ATTACHMENTS.' archivos.',
            ]);
        }

        foreach ($attachments as $file) {
            if (! $file instanceof UploadedFile) {
                throw ValidationException::withMessages(['attachments' => 'Uno de los archivos adjuntos no es válido.']);
            }

            if (($file->getSize() ?: 0) > self::MAX_ATTACHMENT_KB * 1024) {
                throw ValidationException::withMessages([
                    'attachments' => 'Cada archivo debe pesar como máximo 10 MB.',
                ]);
            }

            $extension = strtolower($file->getClientOriginalExtension());

            if (! in_array($extension, self::ALLOWED_ATTACHMENT_MIMES, true)) {
                throw ValidationException::withMessages([
                    'attachments' => 'Formato de archivo no permitido. Usa PDF, Word, Excel, imágenes o ZIP.',
                ]);
            }
        }
    }

    protected function requestHash(
        User $user,
        Company $company,
        ServiceModule $module,
        ?string $freeText,
        \Illuminate\Support\Collection $selections,
        array $filterSnapshot,
        array $attachments
    ): string {
        $payload = [
            'company' => $company->id,
            'user' => $user->id,
            'module' => $module->code,
            'free_text' => Str::lower(Str::squish((string) $freeText)),
            'selections' => $selections
                ->map(fn (array $selection) => [
                    'offering' => $selection['offering_id'],
                    'details' => Str::lower(Str::squish((string) $selection['details'])),
                ])
                ->sortBy('offering')
                ->values()
                ->all(),
            'filters' => [
                'scope' => $filterSnapshot['scope'],
                'norm' => data_get($filterSnapshot, 'norm.code'),
                'edition' => data_get($filterSnapshot, 'edition.label'),
                'clause' => data_get($filterSnapshot, 'clause.code'),
                'assistance' => $filterSnapshot['assistance_type'],
                'document' => $filterSnapshot['document_class'],
            ],
            'attachments' => collect($attachments)
                ->map(fn (UploadedFile $file) => [
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                ])
                ->sortBy('name')
                ->values()
                ->all(),
        ];

        return hash('sha256', json_encode($payload));
    }

    protected function titleFor(ServiceModule $module, \Illuminate\Support\Collection $offerings, ?string $freeText): string
    {
        if ($offerings->isNotEmpty()) {
            $first = $offerings->first();
            $extra = $offerings->count() - 1;

            return $first->name.($extra > 0 ? " y {$extra} servicio".($extra === 1 ? '' : 's').' más' : '');
        }

        $snippet = Str::limit(Str::squish((string) $freeText), 70);

        return $snippet !== ''
            ? $snippet
            : 'Solicitud abierta — '.$module->code.' '.$module->name;
    }

    protected function nextReference(): string
    {
        do {
            $reference = 'SOL-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (ServiceRequest::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }

    protected function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
