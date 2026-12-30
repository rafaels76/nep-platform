@php
    $money = fn ($value) => number_format((float) $value, 2, '.', ',');
    $pct = fn ($value) => number_format((float) $value * 100, 2, ',', '.').' %';
    $quote = $quotation;
@endphp

<div class="p-6 max-w-5xl">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('cotizaciones.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">&larr; Volver a cotizaciones</a>
            <div class="mt-2 text-xs font-medium uppercase tracking-wide text-gray-400">
                Propuesta técnica y económica · {{ $quote->displayReference() }}
            </div>
            <h1 class="text-xl font-semibold">{{ $quote->title }}</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $quote->company?->name }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded px-3 py-1 text-sm {{ $quote->status->badgeClasses() }}">{{ $quote->status->label() }}</span>
            @if ($quote->status->isVisibleToClient())
                <a href="{{ route('cotizaciones.imprimir', $quote) }}" target="_blank"
                   class="rounded border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">Ver / imprimir oferta</a>
            @endif
        </div>
    </div>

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

    @if ($quote->isExpired() && in_array($quote->status, [\App\Enums\QuotationStatus::Emitida, \App\Enums\QuotationStatus::Vencida], true))
        <div class="mt-4 rounded border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800">
            Esta oferta está vencida (vigencia hasta {{ $quote->valid_until?->format('d/m/Y') }}). Solicita una nueva versión a NEP.
        </div>
    @endif

    <div class="mt-5 space-y-5">
        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-gray-900">Datos de la oferta</h2>
            <dl class="mt-3 grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-gray-500">Referencia y versión</dt><dd>{{ $quote->displayReference() }}</dd></div>
                <div><dt class="text-xs text-gray-500">Fecha de emisión</dt><dd>{{ $quote->issued_at?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-xs text-gray-500">Vigencia</dt><dd>{{ $quote->valid_until?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-xs text-gray-500">Ruta comercial</dt><dd>{{ $quote->route?->label() ?? '—' }}</dd></div>
                <div><dt class="text-xs text-gray-500">Contacto</dt><dd>{{ $quote->contact_name ?: '—' }}{{ $quote->contact_role ? ' · '.$quote->contact_role : '' }}</dd></div>
                <div><dt class="text-xs text-gray-500">Correo</dt><dd>{{ $quote->contact_email ?: '—' }}</dd></div>
            </dl>
        </section>

        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-gray-900">Alcance y resultados</h2>
            <dl class="mt-3 space-y-3 text-sm">
                @foreach ([
                    'needObjective' => 'Necesidad y objetivo',
                    'scope' => 'Alcance / actividades',
                    'exclusions' => 'Exclusiones',
                    'expectedResults' => 'Resultados esperados',
                    'clientInputs' => 'Aportes del cliente',
                    'dependencies' => 'Dependencias y supuestos',
                    'controlsReview' => 'Controles y revisión técnica',
                    'teamResponsibilities' => 'Equipo y responsabilidades',
                ] as $field => $label)
                    @if ($quote->{$field})
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">{{ $label }}</dt>
                            <dd class="mt-0.5 whitespace-pre-line text-gray-700">{{ $quote->{$field} }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        </section>

        @if ($quote->deliverables->isNotEmpty())
            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-gray-900">Entregables y aceptación</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($quote->deliverables as $deliverable)
                        <li class="rounded border border-gray-100 bg-gray-50/60 p-3">
                            <div class="font-medium">{{ $deliverable->title }}</div>
                            @if ($deliverable->acceptance_criteria)
                                <div class="text-xs text-gray-600">Criterio: {{ $deliverable->acceptance_criteria }}</div>
                            @endif
                            @if ($deliverable->accepted_by)
                                <div class="text-xs text-gray-500">Acepta: {{ $deliverable->accepted_by }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-gray-900">Cronograma</h2>
            <dl class="mt-3 grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-gray-500">Condición de inicio</dt><dd>{{ $quote->start_condition ?: '—' }}</dd></div>
                <div><dt class="text-xs text-gray-500">Duración</dt><dd>{{ $quote->duration ?: '—' }}</dd></div>
                <div><dt class="text-xs text-gray-500">Fin estimado / condición</dt><dd>{{ $quote->end_condition ?: '—' }}</dd></div>
                <div><dt class="text-xs text-gray-500">Participación / supervisión</dt><dd>{{ $quote->participation_supervision ?: '—' }}</dd></div>
            </dl>
            @if ($quote->milestones->isNotEmpty())
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($quote->milestones as $milestone)
                        <li class="rounded border border-gray-100 bg-gray-50/60 p-2">
                            <span class="font-medium">{{ $milestone->name }}</span>
                            @if ($milestone->activity) — {{ $milestone->activity }} @endif
                            @if ($milestone->date_or_condition) · {{ $milestone->date_or_condition }} @endif
                            @if ($milestone->responsible) · {{ $milestone->responsible }} @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-gray-900">Precio y condiciones comerciales</h2>
            <div class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                <div class="flex justify-between gap-3 rounded bg-gray-50 px-3 py-2"><span class="text-gray-500">Modalidad</span><span>{{ $quote->modality === 'por_hh' ? 'Por HH (con límites)' : 'Precio fijo' }}</span></div>
                <div class="flex justify-between gap-3 rounded bg-gray-50 px-3 py-2"><span class="text-gray-500">Moneda</span><span>{{ $quote->currency }}</span></div>
                <div class="flex justify-between gap-3 rounded bg-gray-50 px-3 py-2"><span class="text-gray-500">Precio neto</span><span>{{ $money($quote->net_price) }}</span></div>
                <div class="flex justify-between gap-3 rounded bg-gray-50 px-3 py-2"><span class="text-gray-500">Impuesto ({{ $pct($quote->tax_rate) }})</span><span>{{ $money($quote->tax_amount) }}</span></div>
                <div class="flex justify-between gap-3 rounded bg-gray-50 px-3 py-2 font-semibold"><span>Total</span><span>{{ $quote->currency }} {{ $money($quote->client_total) }}</span></div>
                <div class="flex justify-between gap-3 rounded bg-gray-50 px-3 py-2"><span class="text-gray-500">Anticipo ({{ $pct($quote->advance_pct) }})</span><span>{{ $money($quote->advance_amount) }}</span></div>
                <div class="flex justify-between gap-3 rounded bg-gray-50 px-3 py-2"><span class="text-gray-500">Saldo</span><span>{{ $money($quote->balance_amount) }}</span></div>
                <div class="flex justify-between gap-3 rounded bg-gray-50 px-3 py-2"><span class="text-gray-500">Plazo de cobro</span><span>{{ $quote->collection_term_days }} días</span></div>
            </div>
            <dl class="mt-4 space-y-2 text-sm">
                @foreach ([
                    'balanceTerms' => 'Saldo / hitos de pago',
                    'fiscalTreatment' => 'Tratamiento fiscal',
                    'confidentialityIp' => 'Confidencialidad / propiedad intelectual',
                    'changesCancellation' => 'Cambios / cancelación',
                    'startConditions' => 'Condiciones de inicio',
                    'limitsExcess' => 'Límites / excedentes',
                    'reimbursables' => 'Gastos reembolsables',
                    'billingMethod' => 'Medio / facturación',
                ] as $field => $label)
                    @if ($quote->{$field})
                        <div>
                            <dt class="text-xs text-gray-500">{{ $label }}</dt>
                            <dd class="whitespace-pre-line text-gray-700">{{ $quote->{$field} }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        </section>

        @if ($quote->status === \App\Enums\QuotationStatus::Aceptada && $quote->contract)
            <section class="rounded-lg border border-green-200 bg-green-50 p-5 text-sm text-green-800">
                <h2 class="text-sm font-semibold">Oferta aceptada</h2>
                <p class="mt-1">
                    Versión v{{ $quote->version }} aceptada el {{ $quote->accepted_at?->format('d/m/Y H:i') }}.
                    Contrato formalizado: <span class="font-medium">{{ $quote->contract->reference }}</span>.
                </p>
            </section>
        @endif

        @if ($canDecide)
            <section class="rounded-lg border border-indigo-200 bg-indigo-50/40 p-5">
                <h2 class="text-sm font-semibold text-gray-900">Decisión de la empresa sobre la oferta</h2>
                <p class="mt-1 text-xs text-gray-600">
                    La aceptación se registra para la versión {{ $quote->version }} identificada arriba y no equivale a la
                    aprobación interna de NEP ni confirma por sí sola el inicio de trabajos.
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Nombre del representante</label>
                        <input type="text" wire:model="acceptedByName" class="w-full rounded border-gray-300 text-sm">
                        @error('decision') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Cargo</label>
                        <input type="text" wire:model="acceptedByPosition" class="w-full rounded border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Fecha estimada de inicio (opcional)</label>
                        <input type="date" wire:model="startsAt" class="w-full rounded border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Evidencia firmada (opcional)</label>
                        <input type="file" wire:model="evidence" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full text-sm">
                        @error('evidence') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-gray-600">Comentarios / cambios solicitados</label>
                        <textarea rows="3" wire:model="comments" class="w-full rounded border-gray-300 text-sm"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" wire:model="acceptAuthority" class="mt-0.5 rounded border-gray-300">
                            <span>Confirmo que tengo facultades para aceptar esta oferta en nombre de la empresa.</span>
                        </label>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" wire:click="accept"
                            wire:confirm="¿Aceptar la oferta en la versión indicada?"
                            class="rounded bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700">
                        Aceptar oferta
                    </button>
                    <button type="button" wire:click="requestChanges"
                            wire:confirm="¿Enviar la oferta a NEP solicitando cambios?"
                            class="rounded border border-amber-300 px-3 py-2 text-sm text-amber-800 hover:bg-amber-50">
                        Solicitar cambios
                    </button>
                    <button type="button" wire:click="reject"
                            wire:confirm="¿Rechazar esta oferta?"
                            class="rounded border border-red-300 px-3 py-2 text-sm text-red-700 hover:bg-red-50">
                        Rechazar oferta
                    </button>
                </div>
            </section>
        @endif

        @if ($quote->acceptances->isNotEmpty())
            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-gray-900">Historial de decisiones del cliente</h2>
                <ul class="mt-2 space-y-1 text-xs text-gray-600">
                    @foreach ($quote->acceptances as $acceptance)
                        <li>
                            {{ $acceptance->decided_at?->format('d/m/Y H:i') }} ·
                            <span class="font-medium">{{ $acceptance->decisionLabel() }}</span>
                            · {{ $acceptance->accepted_by_name }}
                            @if ($acceptance->comments) — {{ $acceptance->comments }} @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</div>
