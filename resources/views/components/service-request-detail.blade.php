@props(['serviceRequest'])

@php
    $filters = $serviceRequest->filters ?? [];
    $status = $serviceRequest->status;
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-gray-400">{{ $serviceRequest->reference }}</p>
            <h1 class="text-xl font-semibold">{{ $serviceRequest->title }}</h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ $serviceRequest->company?->name }} · Solicitante: {{ $serviceRequest->creator?->name }}
            </p>
        </div>
        <span class="rounded px-3 py-1 text-sm {{ $status->badgeClasses() }}">{{ $status->label() }}</span>
    </div>

    <dl class="grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
        <div>
            <dt class="text-gray-500">Fecha de envío</dt>
            <dd>{{ $serviceRequest->created_at?->timezone('America/Caracas')->format('d/m/Y H:i') }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Última actualización</dt>
            <dd>{{ $serviceRequest->updated_at?->timezone('America/Caracas')->format('d/m/Y H:i') }}</dd>
        </div>
        @if ($serviceRequest->reviewer)
            <div>
                <dt class="text-gray-500">Revisado por</dt>
                <dd>{{ $serviceRequest->reviewer->name }}</dd>
            </div>
        @endif
        @if ($serviceRequest->convertedCase)
            <div>
                <dt class="text-gray-500">Caso generado</dt>
                <dd>
                    <a href="{{ route('casos.show', $serviceRequest->convertedCase) }}" wire:navigate class="text-indigo-600 hover:underline">
                        Ver caso
                    </a>
                </dd>
            </div>
        @endif
        @if ($serviceRequest->status_reason)
            <div class="sm:col-span-2">
                <dt class="text-gray-500">Motivo / nota de revisión</dt>
                <dd class="whitespace-pre-line">{{ $serviceRequest->status_reason }}</dd>
            </div>
        @endif
    </dl>

    @if ($serviceRequest->free_text)
        <div>
            <h2 class="text-sm font-semibold text-gray-900">Descripción del requerimiento</h2>
            <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ $serviceRequest->free_text }}</p>
        </div>
    @endif

    <div>
        <h2 class="text-sm font-semibold text-gray-900">Filtros indicados</h2>
        <dl class="mt-2 grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-gray-500">Alcance</dt><dd>{{ $filters['scope_label'] ?? 'Por definir' }}</dd></div>
            <div><dt class="text-xs text-gray-500">Tipo de asistencia</dt><dd>{{ $filters['assistance_type_label'] ?? 'Por definir' }}</dd></div>
            <div><dt class="text-xs text-gray-500">Norma</dt><dd>{{ data_get($filters, 'norm.code') ?? 'Por definir' }}{{ data_get($filters, 'norm.name') ? ' — '.data_get($filters, 'norm.name') : '' }}</dd></div>
            <div><dt class="text-xs text-gray-500">Edición</dt><dd>{{ data_get($filters, 'edition.label') ?? 'Por definir' }}</dd></div>
            <div><dt class="text-xs text-gray-500">Cláusula</dt><dd>{{ data_get($filters, 'clause.code') ?? 'Por definir' }}{{ data_get($filters, 'clause.title') ? ' — '.data_get($filters, 'clause.title') : '' }}</dd></div>
            <div><dt class="text-xs text-gray-500">Clase de documento</dt><dd>{{ $filters['document_class_label'] ?? 'Por definir' }}</dd></div>
        </dl>
    </div>

    <div>
        <h2 class="text-sm font-semibold text-gray-900">Servicios seleccionados</h2>
        @forelse ($serviceRequest->selections as $selection)
            <div class="mt-2 rounded border border-gray-100 bg-gray-50/60 p-3">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <div class="text-sm font-medium">
                        @if ($selection->component_code)
                            <span class="text-gray-500">{{ $selection->component_code }} ·</span>
                        @endif
                        {{ $selection->service_name }}
                    </div>
                    <span class="text-xs text-gray-400">{{ $selection->service_code }}</span>
                </div>
                @if ($selection->details)
                    <p class="mt-1 text-xs text-gray-600">{{ $selection->details }}</p>
                @endif
            </div>
        @empty
            <p class="mt-2 text-sm text-gray-400">Requerimiento abierto sin servicios preseleccionados.</p>
        @endforelse
    </div>

    @if ($serviceRequest->attachments->isNotEmpty())
        <div>
            <h2 class="text-sm font-semibold text-gray-900">Archivos adjuntos</h2>
            <ul class="mt-2 space-y-1 text-sm">
                @foreach ($serviceRequest->attachments as $attachment)
                    <li>
                        <a href="{{ route('solicitudes.adjuntos', ['serviceRequest' => $serviceRequest, 'attachment' => $attachment]) }}"
                           class="text-indigo-600 hover:underline">
                            {{ $attachment->original_name }}
                        </a>
                        <span class="text-xs text-gray-400">({{ $attachment->humanSize() }})</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($serviceRequest->relationLoaded('activities') && $serviceRequest->activities->isNotEmpty())
        <div>
            <h2 class="text-sm font-semibold text-gray-900">Historial de la solicitud</h2>
            <ol class="mt-2 space-y-2 border-l border-gray-200 pl-4 text-sm">
                @foreach ($serviceRequest->activities->where('event', '!=', 'created') as $entry)
                    <li class="relative">
                        <span class="absolute -left-[21px] mt-1.5 h-2 w-2 rounded-full bg-gray-300"></span>
                        <p class="text-gray-700">{{ $entry->description }}</p>
                        <p class="text-xs text-gray-400">
                            {{ $entry->created_at?->timezone('America/Caracas')->format('d/m/Y H:i') }}
                            · {{ $entry->causer?->name ?? 'Sistema' }}
                        </p>
                        @php
                            $changes = collect($entry->properties['attributes'] ?? []);
                            $old = collect($entry->properties['old'] ?? []);
                            $fieldLabels = [
                                'status' => 'Estado',
                                'title' => 'Título',
                                'converted_case_id' => 'Caso convertido',
                                'reviewed_by' => 'Revisado por',
                            ];
                            $formatValue = function (string $field, $value) {
                                if ($value === null || $value === '') {
                                    return '—';
                                }

                                if ($field === 'status') {
                                    return \App\Enums\ServiceRequestStatus::tryFrom((string) $value)?->label() ?? $value;
                                }

                                return $value;
                            };
                        @endphp
                        @if ($changes->isNotEmpty())
                            <ul class="mt-1 space-y-0.5 text-xs text-gray-500">
                                @foreach ($changes as $field => $value)
                                    <li>
                                        {{ $fieldLabels[$field] ?? $field }}:
                                        @if ($old->has($field))
                                            <span class="line-through">{{ $formatValue($field, $old[$field]) }}</span>
                                            &rarr;
                                        @endif
                                        {{ $formatValue($field, $value) }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</div>
