<div class="p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Cotizaciones y ofertas recibidas</h1>
            <p class="text-sm text-gray-500">Revisa las ofertas emitidas por NEP y registra su aceptación, rechazo o solicitud de cambios.</p>
        </div>
        <a href="{{ route('solicitudes.index') }}" wire:navigate
           class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Mis solicitudes</a>
    </div>

    <div class="mt-5 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Oferta</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Servicio</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Estado</th>
                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-500">Total</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Vigencia</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($quotations as $quotation)
                    <tr wire:key="quotation-{{ $quotation->id }}">
                        <td class="px-4 py-3 text-sm font-medium">
                            <a href="{{ route('cotizaciones.show', $quotation) }}" wire:navigate class="text-indigo-600 hover:underline">
                                {{ $quotation->reference }} · v{{ $quotation->version }}
                            </a>
                            <div class="text-xs text-gray-400">{{ $quotation->issued_at?->format('d/m/Y') ? 'Emitida '.$quotation->issued_at->format('d/m/Y') : '' }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            {{ $quotation->title }}
                            @if ($quotation->serviceRequest)
                                <div class="text-xs text-gray-400">Solicitud {{ $quotation->serviceRequest->reference }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <span class="rounded px-2 py-1 text-xs {{ $quotation->status->badgeClasses() }}">
                                {{ $quotation->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-sm">
                            {{ $quotation->currency }} {{ number_format((float) $quotation->client_total, 2, '.', ',') }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">
                            {{ $quotation->valid_until?->format('d/m/Y') ?? '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-400">Todavía no tienes ofertas emitidas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $quotations->links() }}
    </div>
</div>
