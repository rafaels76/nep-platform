@php
    $money = fn ($value) => number_format((float) $value, 2, '.', ',');
    $pct = fn ($value) => number_format((float) $value * 100, 2, ',', '.').' %';
    $quote = $quotation;
    $pendingBlocked = $quote->status === \App\Enums\QuotationStatus::PendienteAprobacion;
@endphp

<div class="p-6 max-w-6xl">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('admin.cotizaciones.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">&larr; Volver a cotizaciones</a>
            <div class="mt-2 text-xs font-medium uppercase tracking-wide text-gray-400">
                Cotización OP03 · {{ $quote->displayReference() }}
            </div>
            <h1 class="text-xl font-semibold">{{ $quote->title }}</h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ $quote->company?->name }}
                @if ($quote->serviceRequest)
                    · Solicitud
                    <a href="{{ route('admin.solicitudes.show', $quote->serviceRequest) }}" wire:navigate class="text-indigo-600 hover:underline">{{ $quote->serviceRequest->reference }}</a>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded px-3 py-1 text-sm {{ $quote->status->badgeClasses() }}">{{ $quote->status->label() }}</span>
            @if ($quote->status->isVisibleToClient())
                <a href="{{ route('cotizaciones.imprimir', $quote) }}" target="_blank"
                   class="rounded border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">Imprimir oferta</a>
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
            <ul class="list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($quote->isExpired() && in_array($quote->status, [\App\Enums\QuotationStatus::Emitida, \App\Enums\QuotationStatus::Vencida], true))
        <div class="mt-4 rounded border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800">
            La vigencia de esta oferta está vencida ({{ $quote->valid_until?->format('d/m/Y') }}). Crea una nueva versión para volver a ofertar.
        </div>
    @endif

    @if ($quote->parent)
        <div class="mt-4 rounded border border-gray-200 bg-gray-50 px-4 py-2 text-sm text-gray-600">
            Nueva versión de
            <a href="{{ route('admin.cotizaciones.show', $quote->parent) }}" wire:navigate class="text-indigo-600 hover:underline">{{ $quote->parent->displayReference() }}</a>.
        </div>
    @endif

    {{-- 1. Identificación y cliente --}}
    <section class="mt-5 rounded-lg border border-gray-200 bg-white p-5">
        <h2 class="text-sm font-semibold text-gray-900">1. Cliente, origen y ruta comercial</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-medium text-gray-600">Título del servicio</label>
                <input type="text" wire:model="title" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Ruta comercial</label>
                <select wire:model="route" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
                    @foreach ($routeOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Interlocutor / contacto</label>
                <input type="text" wire:model="contactName" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Cargo</label>
                <input type="text" wire:model="contactRole" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Correo</label>
                <input type="email" wire:model="contactEmail" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Teléfono</label>
                <input type="text" wire:model="contactPhone" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Familia / módulo</label>
                <p class="rounded border border-gray-100 bg-gray-50 px-3 py-2 text-sm text-gray-600">
                    {{ $quote->service_family_code ?: '—' }} / {{ $quote->service_module_code ?: '—' }}
                </p>
            </div>
        </div>
    </section>

    {{-- 2. Alcance y entregables --}}
    <section class="mt-5 rounded-lg border border-gray-200 bg-white p-5">
        <h2 class="text-sm font-semibold text-gray-900">2. Alcance y entregables</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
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
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">{{ $label }}</label>
                    <textarea rows="3" wire:model="{{ $field }}" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm"></textarea>
                </div>
            @endforeach
        </div>

        <div class="mt-5 border-t border-gray-100 pt-4">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Entregables (máx. 4)</h3>
                @if ($editable)
                    <button type="button" wire:click="addDeliverable" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-50">+ Agregar entregable</button>
                @endif
            </div>
            <div class="mt-3 space-y-3">
                @forelse ($deliverables as $index => $deliverable)
                    <div wire:key="deliverable-{{ $index }}" class="grid gap-2 rounded border border-gray-100 bg-gray-50/60 p-3 sm:grid-cols-12">
                        <div class="sm:col-span-4">
                            <label class="mb-1 block text-[11px] text-gray-500">Entregable</label>
                            <input type="text" wire:model="deliverables.{{ $index }}.title" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
                        </div>
                        <div class="sm:col-span-5">
                            <label class="mb-1 block text-[11px] text-gray-500">Criterio de aceptación</label>
                            <input type="text" wire:model="deliverables.{{ $index }}.acceptance_criteria" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-[11px] text-gray-500">Acepta</label>
                            <input type="text" wire:model="deliverables.{{ $index }}.accepted_by" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
                        </div>
                        <div class="flex items-end sm:col-span-1">
                            @if ($editable)
                                <button type="button" wire:click="removeDeliverable({{ $index }})" class="text-xs text-red-600 hover:underline">Quitar</button>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Sin entregables definidos.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 3. Recursos y HH --}}
    <section class="mt-5 rounded-lg border border-gray-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">3. Recursos profesionales y HH</h2>
                <p class="text-xs text-gray-500">Tarifas de referencia F4 Control 045. Edita honorario/tarifa si el caso lo justifica.</p>
            </div>
            @if ($editable)
                <button type="button" wire:click="addLine" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-50">+ Agregar línea HH</button>
            @endif
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead>
                    <tr>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">Especialidad / actividad</th>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">Categoría</th>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">HH</th>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">Honorario USD/HH</th>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">Tarifa USD/HH</th>
                        <th class="px-2 py-2 text-right text-xs text-gray-500">Costo</th>
                        <th class="px-2 py-2 text-right text-xs text-gray-500">Venta ref.</th>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">Evidencia / control</th>
                        <th class="px-2 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($lines as $index => $line)
                        <tr wire:key="line-{{ $index }}">
                            <td class="px-2 py-2 min-w-[14rem]">
                                <input type="text" wire:model="lines.{{ $index }}.specialty" @disabled(! $editable)
                                       placeholder="Especialidad" class="w-full rounded border-gray-300 text-xs">
                                <input type="text" wire:model="lines.{{ $index }}.activity_period" @disabled(! $editable)
                                       placeholder="Actividad / período" class="mt-1 w-full rounded border-gray-300 text-xs">
                            </td>
                            <td class="px-2 py-2">
                                <select wire:model.live="lines.{{ $index }}.category" @disabled(! $editable) class="rounded border-gray-300 text-xs">
                                    @foreach ($rateParameters as $code => $param)
                                        <option value="{{ $code }}">{{ $param['label'] }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-2 w-20">
                                <input type="number" step="0.01" min="0" wire:model="lines.{{ $index }}.hours" @disabled(! $editable) class="w-20 rounded border-gray-300 text-xs">
                            </td>
                            <td class="px-2 py-2 w-24">
                                <input type="number" step="0.01" min="0" wire:model="lines.{{ $index }}.honorario_usd_hh" @disabled(! $editable) class="w-24 rounded border-gray-300 text-xs">
                            </td>
                            <td class="px-2 py-2 w-24">
                                <input type="number" step="0.01" min="0" wire:model="lines.{{ $index }}.tarifa_usd_hh" @disabled(! $editable) class="w-24 rounded border-gray-300 text-xs">
                            </td>
                            <td class="px-2 py-2 text-right text-xs text-gray-600">{{ $money($line['hours'] * $line['honorario_usd_hh']) }}</td>
                            <td class="px-2 py-2 text-right text-xs text-gray-600">{{ $money($line['hours'] * $line['tarifa_usd_hh']) }}</td>
                            <td class="px-2 py-2 min-w-[10rem]">
                                <input type="text" wire:model="lines.{{ $index }}.availability_evidence" @disabled(! $editable)
                                       placeholder="Disponibilidad / evidencia" class="w-full rounded border-gray-300 text-xs">
                            </td>
                            <td class="px-2 py-2">
                                @if ($editable)
                                    <button type="button" wire:click="removeLine({{ $index }})" class="text-xs text-red-600 hover:underline">Quitar</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-2 py-4 text-center text-sm text-gray-400">Sin líneas de HH.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50 text-xs font-medium">
                        <td colspan="5" class="px-2 py-2 text-right">Totales de referencia</td>
                        <td class="px-2 py-2 text-right">{{ $money($quote->honorarios_total) }}</td>
                        <td class="px-2 py-2 text-right">{{ $money($quote->reference_sale_total) }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    {{-- 4. Costos directos e indirectos --}}
    <section class="mt-5 rounded-lg border border-gray-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">4. Costos directos e indirectos / contingencias</h2>
                <p class="text-xs text-gray-500">Costos sustentados; no duplicar cargas de coordinación (5 %) ni otras cargas (2 %).</p>
            </div>
            @if ($editable)
                <div class="flex gap-2">
                    <button type="button" wire:click="addCost('directo')" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-50">+ Directo</button>
                    <button type="button" wire:click="addCost('indirecto')" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-50">+ Indirecto</button>
                </div>
            @endif
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead>
                    <tr>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">Tipo</th>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">Concepto</th>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">Justificación / fuente</th>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">Cant.</th>
                        <th class="px-2 py-2 text-left text-xs text-gray-500">Costo unit. USD</th>
                        <th class="px-2 py-2 text-right text-xs text-gray-500">Total USD</th>
                        <th class="px-2 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($costs as $index => $cost)
                        <tr wire:key="cost-{{ $index }}">
                            <td class="px-2 py-2">
                                <select wire:model="costs.{{ $index }}.type" @disabled(! $editable) class="rounded border-gray-300 text-xs">
                                    <option value="directo">Directo</option>
                                    <option value="indirecto">Indirecto</option>
                                </select>
                            </td>
                            <td class="px-2 py-2 min-w-[12rem]">
                                <input type="text" wire:model="costs.{{ $index }}.concept" @disabled(! $editable) class="w-full rounded border-gray-300 text-xs">
                            </td>
                            <td class="px-2 py-2 min-w-[14rem]">
                                <input type="text" wire:model="costs.{{ $index }}.justification_source" @disabled(! $editable) class="w-full rounded border-gray-300 text-xs">
                            </td>
                            <td class="px-2 py-2 w-20">
                                <input type="number" step="0.01" min="0" wire:model="costs.{{ $index }}.quantity" @disabled(! $editable) class="w-20 rounded border-gray-300 text-xs">
                            </td>
                            <td class="px-2 py-2 w-28">
                                <input type="number" step="0.01" min="0" wire:model="costs.{{ $index }}.unit_cost_usd" @disabled(! $editable) class="w-28 rounded border-gray-300 text-xs">
                            </td>
                            <td class="px-2 py-2 text-right text-xs text-gray-600">{{ $money($cost['quantity'] * $cost['unit_cost_usd']) }}</td>
                            <td class="px-2 py-2">
                                @if ($editable)
                                    <button type="button" wire:click="removeCost({{ $index }})" class="text-xs text-red-600 hover:underline">Quitar</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-2 py-4 text-center text-sm text-gray-400">Sin costos adicionales.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50 text-xs font-medium">
                        <td colspan="5" class="px-2 py-2 text-right">Totales</td>
                        <td class="px-2 py-2 text-right">{{ $money($quote->direct_costs_total + $quote->indirect_costs_total) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    {{-- 5. Precio y margen (uso interno) --}}
    <section class="mt-5 rounded-lg border border-amber-200 bg-amber-50/40 p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">5. Costeo y precio · USO INTERNO</h2>
                <p class="text-xs text-gray-500">No mostrar costos, honorarios ni márgenes en la oferta al cliente.</p>
            </div>
            <span class="rounded px-2 py-1 text-xs {{ $quote->calculation_status === 'ok' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                Control aritmético: {{ $quote->calculation_status === 'ok' ? 'OK' : 'REVISAR' }}
            </span>
        </div>

        @if (! $parametersAuthorized)
            <div class="mt-3 rounded border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                Los parámetros económicos vigentes están en estado de referencia/no autorizado. Administración/Dirección
                deben validarlos en «Tarifas y parámetros» antes de emitir ofertas vinculantes.
            </div>
        @endif

        @if (! empty($quote->calculation_notes))
            <ul class="mt-3 list-inside list-disc rounded border border-red-200 bg-white px-4 py-2 text-xs text-red-700">
                @foreach ($quote->calculation_notes as $note)
                    <li>{{ $note }}</li>
                @endforeach
            </ul>
        @endif

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Suplemento comercial USD</label>
                <input type="number" step="0.01" min="0" wire:model="commercialSupplement" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Precio base alternativo USD</label>
                <input type="number" step="0.01" min="0" wire:model="alternateBasePrice" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Descuento USD</label>
                <input type="number" step="0.01" min="0" wire:model="discountUsd" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Justificación precio / descuento</label>
                <input type="text" wire:model="priceJustification" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Coordinación OP04/OP05 %</label>
                <input type="number" step="0.01" min="0" max="99" wire:model="coordinationPct" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Otras cargas %</label>
                <input type="number" step="0.01" min="0" max="99" wire:model="otherChargesPct" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Impuesto %</label>
                <input type="number" step="0.01" min="0" max="100" wire:model="taxRatePct" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Anticipo %</label>
                <input type="number" step="0.01" min="0" max="100" wire:model="advancePct" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
        </div>

        <div class="mt-4">
            <label class="mb-1 block text-xs font-medium text-gray-600">Criterio económico y liquidez</label>
            <textarea rows="2" wire:model="economicRationale" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm"></textarea>
        </div>

        <div class="mt-4 grid gap-2 rounded border border-amber-200 bg-white p-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div class="flex justify-between gap-3"><span class="text-gray-500">Honorarios (costo)</span><span>{{ $money($quote->honorarios_total) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Otros directos</span><span>{{ $money($quote->direct_costs_total) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Indirectos / contingencias</span><span>{{ $money($quote->indirect_costs_total) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Venta referencia HH</span><span>{{ $money($quote->reference_sale_total) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Precio base</span><span>{{ $money($quote->base_price) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Precio neto</span><span class="font-medium">{{ $quote->currency }} {{ $money($quote->net_price) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Costo total</span><span>{{ $money($quote->total_cost) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Resultado estimado</span><span>{{ $money($quote->estimated_result) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Margen sobre venta</span><span>{{ $pct($quote->margin_on_sale) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Mark-up sobre costo</span><span>{{ $pct($quote->markup_on_cost) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Impuesto</span><span>{{ $money($quote->tax_amount) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Total cliente</span><span class="font-semibold">{{ $quote->currency }} {{ $money($quote->client_total) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Anticipo</span><span>{{ $money($quote->advance_amount) }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-gray-500">Saldo</span><span>{{ $money($quote->balance_amount) }}</span></div>
        </div>
    </section>

    {{-- 6. Cronograma y condiciones --}}
    <section class="mt-5 rounded-lg border border-gray-200 bg-white p-5">
        <h2 class="text-sm font-semibold text-gray-900">6. Cronograma y condiciones comerciales</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Condición de inicio</label>
                <input type="text" wire:model="startCondition" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Duración / unidad</label>
                <input type="text" wire:model="duration" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Fin estimado / condición</label>
                <input type="text" wire:model="endCondition" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Vigencia de la oferta</label>
                <input type="date" wire:model="validUntil" @disabled(! $editable && ! ($quote->status === \App\Enums\QuotationStatus::Aprobada && $canIssue)) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Modalidad</label>
                <select wire:model="modality" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
                    <option value="precio_fijo">Precio fijo</option>
                    <option value="por_hh">Por HH (con límite y excedentes)</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Moneda</label>
                <input type="text" maxlength="3" wire:model="currency" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Plazo de cobro (días)</label>
                <input type="number" min="1" max="60" wire:model="collectionTermDays" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Participación / supervisión</label>
                <input type="text" wire:model="participationSupervision" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
            </div>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach ([
                'balanceTerms' => 'Saldo / hitos de pago',
                'fiscalTreatment' => 'Tratamiento fiscal',
                'confidentialityIp' => 'Confidencialidad / propiedad intelectual',
                'changesCancellation' => 'Cambios / cancelación',
                'startConditions' => 'Condiciones de inicio',
                'limitsExcess' => 'Límites / excedentes',
                'reimbursables' => 'Gastos reembolsables',
                'billingMethod' => 'Medio / facturación',
                'availabilityConditions' => 'Disponibilidad / sustituciones',
            ] as $field => $label)
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">{{ $label }}</label>
                    <textarea rows="2" wire:model="{{ $field }}" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm"></textarea>
                </div>
            @endforeach
        </div>

        <div class="mt-5 border-t border-gray-100 pt-4">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Cronograma / hitos</h3>
                @if ($editable)
                    <button type="button" wire:click="addMilestone" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-50">+ Agregar hito</button>
                @endif
            </div>
            <div class="mt-3 space-y-2">
                @forelse ($milestones as $index => $milestone)
                    <div wire:key="milestone-{{ $index }}" class="grid gap-2 rounded border border-gray-100 bg-gray-50/60 p-3 sm:grid-cols-12">
                        <div class="sm:col-span-3">
                            <label class="mb-1 block text-[11px] text-gray-500">Hito</label>
                            <input type="text" wire:model="milestones.{{ $index }}.name" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
                        </div>
                        <div class="sm:col-span-5">
                            <label class="mb-1 block text-[11px] text-gray-500">Actividad</label>
                            <input type="text" wire:model="milestones.{{ $index }}.activity" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-[11px] text-gray-500">Fecha / condición</label>
                            <input type="text" wire:model="milestones.{{ $index }}.date_or_condition" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-[11px] text-gray-500">Responsable</label>
                            <input type="text" wire:model="milestones.{{ $index }}.responsible" @disabled(! $editable) class="w-full rounded border-gray-300 text-sm">
                        </div>
                        <div class="flex items-end sm:col-span-12">
                            @if ($editable)
                                <button type="button" wire:click="removeMilestone({{ $index }})" class="text-xs text-red-600 hover:underline">Quitar</button>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Sin hitos registrados.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 7. Aprobación interna --}}
    <section class="mt-5 rounded-lg border border-indigo-200 bg-indigo-50/30 p-5">
        <h2 class="text-sm font-semibold text-gray-900">7. Aprobación interna · OPS-0019</h2>
        <p class="mt-1 text-xs text-gray-500">
            La aprobación interna no sustituye la aceptación del cliente; ambos eventos quedan registrados por separado.
        </p>

        <div class="mt-4 grid gap-2 sm:grid-cols-2">
            @foreach ($requiredChecks as $key => $label)
                <label class="flex items-start gap-2 rounded border border-gray-200 bg-white px-3 py-2 text-sm">
                    <input type="checkbox" wire:model="checks.{{ $key }}"
                           @disabled(! ($editable || ($pendingBlocked && $canApprove)))
                           class="mt-0.5 rounded border-gray-300">
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Autoridad / delegación</label>
                <input type="text" wire:model="approvalAuthority" @disabled(! ($editable || ($pendingBlocked && $canApprove))) class="w-full rounded border-gray-300 text-sm" placeholder="Dirección o delegado">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">Comentarios / motivo de devolución</label>
                <input type="text" wire:model="approvalComments" @disabled(! ($editable || ($pendingBlocked && $canApprove))) class="w-full rounded border-gray-300 text-sm">
            </div>
        </div>

        @if ($pendingBlocked && $canApprove)
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" wire:click="approve"
                        wire:confirm="¿Aprobar internamente esta cotización? Quedará congelada la versión."
                        class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    Aprobar internamente
                </button>
                <button type="button" wire:click="rejectApproval"
                        wire:confirm="¿Devolver a borrador esta cotización?"
                        class="rounded border border-red-300 px-3 py-2 text-sm text-red-700 hover:bg-red-50">
                    Devolver a borrador
                </button>
            </div>
        @endif

        @if ($quote->approver)
            <p class="mt-3 text-xs text-gray-500">
                Aprobada por {{ $quote->approver->name }} · {{ $quote->approved_at?->format('d/m/Y H:i') }}.
            </p>
        @endif

        @if ($quote->approvals->isNotEmpty())
            <div class="mt-4 border-t border-indigo-100 pt-3">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Historial de aprobaciones</h3>
                <ul class="mt-2 space-y-1 text-xs text-gray-600">
                    @foreach ($quote->approvals as $approval)
                        <li>
                            {{ $approval->decided_at?->format('d/m/Y H:i') }} ·
                            <span class="{{ $approval->decision === 'aprobada' ? 'text-green-700' : 'text-red-700' }}">{{ $approval->decisionLabel() }}</span>
                            · {{ $approval->authority }} · {{ $approval->user?->name ?? 'Sistema' }}
                            @if ($approval->comments) — {{ $approval->comments }} @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>

    {{-- Aceptación del cliente y contrato --}}
    @if ($quote->acceptances->isNotEmpty() || $quote->contract)
        <section class="mt-5 rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-gray-900">Aceptación del cliente · OPS-0020</h2>
            @if ($quote->acceptances->isNotEmpty())
                <ul class="mt-2 space-y-1 text-xs text-gray-600">
                    @foreach ($quote->acceptances as $acceptance)
                        <li>
                            {{ $acceptance->decided_at?->format('d/m/Y H:i') }} ·
                            <span class="font-medium">{{ $acceptance->decisionLabel() }}</span>
                            · {{ $acceptance->accepted_by_name }} ({{ $acceptance->accepted_by_position ?: 'sin cargo' }})
                            · registrado por {{ $acceptance->user?->name ?? 'Sistema' }}
                            @if ($acceptance->comments) — {{ $acceptance->comments }} @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($quote->contract)
                <p class="mt-2 text-xs text-gray-600">
                    Contrato formalizado: <span class="font-medium">{{ $quote->contract->reference }}</span>
                    · versión aceptada v{{ $quote->contract->accepted_version }}
                    · aceptado {{ $quote->contract->accepted_at?->format('d/m/Y H:i') }}.
                </p>
            @endif
        </section>
    @endif

    {{-- Acciones de flujo --}}
    <div class="mt-5 flex flex-wrap items-center gap-2">
        @if ($editable)
            <button type="button" wire:click="save"
                    class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Guardar borrador y recalcular
            </button>
            @if ($quote->status === \App\Enums\QuotationStatus::Borrador)
                <button type="button" wire:click="submitForReview"
                        class="rounded border border-amber-300 px-3 py-2 text-sm text-amber-800 hover:bg-amber-50">
                    Enviar a revisión
                </button>
            @endif
            @if (in_array($quote->status, [\App\Enums\QuotationStatus::Borrador, \App\Enums\QuotationStatus::EnRevision], true))
                <button type="button" wire:click="submitForApproval"
                        wire:confirm="¿Enviar esta cotización a aprobación interna?"
                        class="rounded border border-indigo-300 px-3 py-2 text-sm text-indigo-800 hover:bg-indigo-50">
                    Enviar a aprobación
                </button>
            @endif
        @endif

        @if ($quote->status === \App\Enums\QuotationStatus::Aprobada && $canIssue)
            <button type="button" wire:click="issue"
                    wire:confirm="¿Emitir la oferta al cliente? Se congelará esta versión."
                    class="rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">
                Emitir oferta al cliente
            </button>
        @endif

        @if ($quote->status->canTransitionTo(\App\Enums\QuotationStatus::Reemplazada) && $canManage)
            <button type="button" wire:click="createRevision"
                    wire:confirm="¿Crear una nueva versión en borrador a partir de esta cotización?"
                    class="rounded border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                Crear nueva versión
            </button>
        @endif

        @if ($quote->status->canTransitionTo(\App\Enums\QuotationStatus::Cancelada) && $canManage)
            <button type="button" wire:click="cancel"
                    wire:confirm="¿Cancelar esta cotización?"
                    class="rounded border border-red-300 px-3 py-2 text-sm text-red-700 hover:bg-red-50">
                Cancelar cotización
            </button>
        @endif
    </div>
</div>
