<div class="p-6 max-w-4xl">
    <a href="{{ route('admin.solicitudes.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">&larr; Volver a la cola</a>

    @if (session('status'))
        <div class="mt-4 rounded border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mt-4 rounded border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mt-4 rounded-lg border border-gray-200 bg-white p-6">
        <x-service-request-detail :service-request="$serviceRequest" />
    </div>

    @if ($serviceRequest->latestQuotation)
        <div class="mt-6 rounded-lg border border-orange-200 bg-orange-50 p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Cotización OP03</h2>
                    <p class="mt-1 text-xs text-gray-600">
                        {{ $serviceRequest->latestQuotation->displayReference() }} ·
                        <span class="font-medium">{{ $serviceRequest->latestQuotation->status->label() }}</span> ·
                        {{ $serviceRequest->latestQuotation->currency }}
                        {{ number_format((float) $serviceRequest->latestQuotation->client_total, 2, '.', ',') }}
                    </p>
                    @if ($serviceRequest->contract)
                        <p class="mt-1 text-xs text-gray-600">
                            Contrato: <span class="font-medium">{{ $serviceRequest->contract->reference }}</span>
                        </p>
                    @endif
                </div>
                @can('cotizaciones.ver')
                    <a href="{{ route('admin.cotizaciones.show', $serviceRequest->latestQuotation) }}" wire:navigate
                       class="rounded border border-orange-300 bg-white px-3 py-1.5 text-sm text-orange-800 hover:bg-orange-100">
                        Abrir cotización
                    </a>
                @endcan
            </div>
            @if ($serviceRequest->latestQuotation->status !== \App\Enums\QuotationStatus::Aceptada && ! $serviceRequest->isConverted())
                <p class="mt-2 text-xs text-orange-800">
                    La conversión en caso requiere que la oferta vigente sea aceptada por el cliente.
                </p>
            @endif
        </div>
    @elseif (! $serviceRequest->isConverted() && $serviceRequest->status !== \App\Enums\ServiceRequestStatus::Descartado)
        <div class="mt-6 rounded-lg border border-orange-200 bg-orange-50/60 p-5">
            <h2 class="text-sm font-semibold text-gray-900">Cotización OP03</h2>
            <p class="mt-1 text-xs text-gray-600">
                Este requerimiento todavía no tiene cotización. OP03 debe aclarar el alcance, costear, obtener aprobación
                interna y registrar la aceptación del cliente antes de la ejecución.
            </p>
            @can('cotizaciones.crear')
                <button type="button" wire:click="startQuotation"
                        wire:confirm="¿Abrir expediente de cotización OP03 para esta solicitud?"
                        class="mt-3 rounded bg-orange-600 px-4 py-2 text-sm font-medium text-white hover:bg-orange-700">
                    Iniciar cotización OP03
                </button>
            @endcan
            @error('quotation') <span class="mt-2 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>
    @endif

    @if ($serviceRequest->isConverted())
        <div class="mt-6 rounded border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            Esta solicitud ya fue convertida en caso.
            <a href="{{ route('casos.show', $serviceRequest->convertedCase) }}" wire:navigate class="font-medium underline">Abrir caso</a>
        </div>
    @elseif ($serviceRequest->status === \App\Enums\ServiceRequestStatus::Descartado)
        <div class="mt-6 rounded border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600">
            Esta solicitud fue descartada y no puede convertirse en caso.
        </div>
    @else
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-gray-900">Revisión OP04</h2>
                <p class="mt-1 text-xs text-gray-500">Registra el avance de la revisión. Estas acciones no crean casos.</p>

                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($serviceRequest->status->canTransitionTo(\App\Enums\ServiceRequestStatus::EnRevision))
                        <button type="button" wire:click="markUnderReview"
                                class="rounded border border-amber-300 px-3 py-1.5 text-sm text-amber-800 hover:bg-amber-50">
                            Poner en revisión
                        </button>
                    @endif

                    @if ($serviceRequest->status->canTransitionTo(\App\Enums\ServiceRequestStatus::Clasificado))
                        <button type="button" wire:click="classify"
                                class="rounded border border-indigo-300 px-3 py-1.5 text-sm text-indigo-800 hover:bg-indigo-50">
                            Clasificar
                        </button>
                    @endif
                </div>

                <div class="mt-5 border-t border-gray-100 pt-4">
                    <label class="mb-1 block text-xs font-medium text-gray-600">Motivo para descartar</label>
                    <textarea rows="2" wire:model="reason" class="w-full rounded border-gray-300 text-sm"
                              placeholder="Explica por qué no se atenderá esta solicitud..."></textarea>
                    @error('reason') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                    <button type="button" wire:click="discard"
                            wire:confirm="¿Descartar esta solicitud? No se creará ningún caso."
                            class="mt-2 rounded border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-50">
                        Descartar solicitud
                    </button>
                </div>
            </section>

            <section class="rounded-lg border border-indigo-200 bg-indigo-50/40 p-5">
                <h2 class="text-sm font-semibold text-gray-900">Convertir en Caso Operacional</h2>
                <p class="mt-1 text-xs text-gray-600">
                    Acción manual y explícita. Solo aquí se crea el caso; no se genera precio, contrato ni asignación automática.
                </p>

                @if ($serviceRequest->canBeConverted())
                    <div class="mt-4 space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Título del caso</label>
                            <input type="text" wire:model="conversionTitle" class="w-full rounded border-gray-300 text-sm">
                            @error('conversionTitle') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Descripción / alcance para el caso</label>
                            <textarea rows="5" wire:model="conversionDescription" class="w-full rounded border-gray-300 text-sm"></textarea>
                            @error('conversionDescription') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                        </div>

                        <button type="button" wire:click="convert"
                                wire:confirm="¿Convertir esta solicitud en un Caso Operacional?"
                                wire:loading.attr="disabled"
                                wire:target="convert"
                                class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
                            Convertir en caso
                        </button>
                        @error('conversion') <span class="block text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>
                @else
                    <p class="mt-4 rounded border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        La conversión está bloqueada mientras la cotización OP03 no tenga aceptación expresa del cliente y
                        contrato formalizado (o mientras la solicitud esté en cotización/rechazada).
                    </p>
                @endif
            </section>
        </div>
    @endif
</div>
