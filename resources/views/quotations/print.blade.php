@php
    $money = fn ($value) => number_format((float) $value, 2, '.', ',');
    $pct = fn ($value) => number_format((float) $value * 100, 2, ',', '.').' %';
    $quote = $quotation;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Oferta {{ $quote->displayReference() }} · NEP</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .print-container { box-shadow: none !important; margin: 0 !important; max-width: none !important; }
        }
    </style>
</head>
<body class="bg-gray-100 p-6 text-gray-900 antialiased">
    <div class="no-print mb-4 flex justify-end gap-2">
        <button type="button" onclick="window.print()" class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Imprimir / Guardar PDF</button>
        <a href="{{ auth()->user()->isInternalStaff() ? route('admin.cotizaciones.show', $quote) : route('cotizaciones.show', $quote) }}" class="rounded border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Volver</a>
    </div>

    <div class="print-container mx-auto max-w-4xl rounded-lg bg-white p-8 shadow-sm">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 pb-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-gray-400">NEP · Ecosistema Empresarial Petit</p>
                <h1 class="mt-1 text-2xl font-semibold">Propuesta técnica y económica</h1>
                <p class="mt-1 text-sm text-gray-500">{{ $quote->reference }} · Versión {{ $quote->version }}</p>
            </div>
            <div class="text-right text-sm text-gray-500">
                <p>Emitida: {{ $quote->issued_at?->format('d/m/Y') ?? '—' }}</p>
                <p>Vigencia: {{ $quote->valid_until?->format('d/m/Y') ?? '—' }}</p>
                <p class="mt-1 font-medium text-gray-700">{{ $quote->status->label() }}</p>
            </div>
        </header>

        <section class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-400">Cliente</h2>
                <p class="mt-1 font-medium">{{ $quote->company?->name }}</p>
                @if ($quote->company?->tax_id)
                    <p class="text-gray-500">RIF / ID fiscal: {{ $quote->company->tax_id }}</p>
                @endif
                @if ($quote->serviceRequest)
                    <p class="text-gray-500">Solicitud: {{ $quote->serviceRequest->reference }}</p>
                @endif
            </div>
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-400">Contacto comercial</h2>
                <p class="mt-1">{{ $quote->contact_name ?: '—' }}</p>
                @if ($quote->contact_role)<p class="text-gray-500">{{ $quote->contact_role }}</p>@endif
                @if ($quote->contact_email)<p class="text-gray-500">{{ $quote->contact_email }}</p>@endif
                @if ($quote->contact_phone)<p class="text-gray-500">{{ $quote->contact_phone }}</p>@endif
            </div>
        </section>

        <section class="mt-6">
            <h2 class="text-lg font-semibold">{{ $quote->title }}</h2>
            <p class="text-sm text-gray-500">{{ $quote->route?->label() }}</p>
        </section>

        <section class="mt-5 space-y-4 text-sm">
            @foreach ([
                'needObjective' => 'Necesidad y objetivo',
                'scope' => 'Alcance y actividades',
                'exclusions' => 'Exclusiones',
                'expectedResults' => 'Resultados esperados',
                'clientInputs' => 'Aportes del cliente',
                'dependencies' => 'Dependencias y supuestos',
                'controlsReview' => 'Controles y revisión técnica',
                'teamResponsibilities' => 'Equipo y responsabilidades',
            ] as $field => $label)
                @if ($quote->{$field})
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-400">{{ $label }}</h3>
                        <p class="mt-1 whitespace-pre-line text-gray-700">{{ $quote->{$field} }}</p>
                    </div>
                @endif
            @endforeach
        </section>

        @if ($quote->deliverables->isNotEmpty())
            <section class="mt-6">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-400">Entregables y aceptación</h3>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($quote->deliverables as $deliverable)
                        <li class="rounded border border-gray-200 p-3">
                            <div class="font-medium">{{ $deliverable->title }}</div>
                            @if ($deliverable->acceptance_criteria)<div class="text-gray-600">Criterio: {{ $deliverable->acceptance_criteria }}</div>@endif
                            @if ($deliverable->accepted_by)<div class="text-gray-500">Acepta: {{ $deliverable->accepted_by }}</div>@endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="mt-6">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-400">Cronograma</h3>
            <div class="mt-2 grid gap-2 text-sm sm:grid-cols-2">
                <div><span class="text-gray-500">Inicio:</span> {{ $quote->start_condition ?: '—' }}</div>
                <div><span class="text-gray-500">Duración:</span> {{ $quote->duration ?: '—' }}</div>
                <div><span class="text-gray-500">Fin estimado:</span> {{ $quote->end_condition ?: '—' }}</div>
                <div><span class="text-gray-500">Supervisión:</span> {{ $quote->participation_supervision ?: '—' }}</div>
            </div>
            @if ($quote->milestones->isNotEmpty())
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach ($quote->milestones as $milestone)
                        <li>
                            <span class="font-medium">{{ $milestone->name }}</span>
                            @if ($milestone->activity) — {{ $milestone->activity }} @endif
                            @if ($milestone->date_or_condition) · {{ $milestone->date_or_condition }} @endif
                            @if ($milestone->responsible) · {{ $milestone->responsible }} @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="mt-6 rounded border border-gray-200 p-4">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-400">Condiciones económicas</h3>
            <table class="mt-3 w-full text-sm">
                <tbody class="divide-y divide-gray-100">
                    <tr><td class="py-1.5 text-gray-500">Modalidad</td><td class="py-1.5 text-right">{{ $quote->modality === 'por_hh' ? 'Por HH (con límites)' : 'Precio fijo' }}</td></tr>
                    <tr><td class="py-1.5 text-gray-500">Moneda</td><td class="py-1.5 text-right">{{ $quote->currency }}</td></tr>
                    <tr><td class="py-1.5 text-gray-500">Precio neto</td><td class="py-1.5 text-right">{{ $money($quote->net_price) }}</td></tr>
                    <tr><td class="py-1.5 text-gray-500">Impuesto ({{ $pct($quote->tax_rate) }})</td><td class="py-1.5 text-right">{{ $money($quote->tax_amount) }}</td></tr>
                    <tr class="font-semibold"><td class="py-2">Total</td><td class="py-2 text-right">{{ $quote->currency }} {{ $money($quote->client_total) }}</td></tr>
                    <tr><td class="py-1.5 text-gray-500">Anticipo ({{ $pct($quote->advance_pct) }})</td><td class="py-1.5 text-right">{{ $money($quote->advance_amount) }}</td></tr>
                    <tr><td class="py-1.5 text-gray-500">Saldo</td><td class="py-1.5 text-right">{{ $money($quote->balance_amount) }}</td></tr>
                    <tr><td class="py-1.5 text-gray-500">Plazo de cobro</td><td class="py-1.5 text-right">{{ $quote->collection_term_days }} días</td></tr>
                </tbody>
            </table>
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

        @if ($quote->serviceRequest)
            <section class="mt-6 text-xs text-gray-500">
                Alcance vinculado a la solicitud {{ $quote->serviceRequest->reference }}. Esta oferta no incluye costos internos,
                honorarios de especialistas ni márgenes de NEP.
            </section>
        @endif

        <section class="mt-8 grid gap-8 text-sm sm:grid-cols-2">
            <div>
                <div class="border-t border-gray-400 pt-2 text-xs text-gray-500">Firma autorizada NEP</div>
                @if ($quote->issuer)
                    <p class="mt-1 text-xs text-gray-600">{{ $quote->issuer->name }} · {{ $quote->issued_at?->format('d/m/Y') }}</p>
                @endif
            </div>
            <div>
                <div class="border-t border-gray-400 pt-2 text-xs text-gray-500">Aceptación del cliente</div>
                @php
                    $acceptance = $quote->acceptances->firstWhere('decision', 'aceptada');
                @endphp
                @if ($acceptance)
                    <p class="mt-1 text-xs text-gray-600">
                        {{ $acceptance->accepted_by_name }}{{ $acceptance->accepted_by_position ? ' · '.$acceptance->accepted_by_position : '' }}
                        · {{ $acceptance->decided_at?->format('d/m/Y') }}
                    </p>
                @else
                    <p class="mt-1 text-xs text-gray-400">Pendiente de aceptación expresa del cliente.</p>
                @endif
            </div>
        </section>
    </div>
</body>
</html>
