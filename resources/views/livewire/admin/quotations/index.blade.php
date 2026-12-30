<div class="p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Cotizaciones y ofertas · OP03</h1>
            <p class="text-sm text-gray-500">Aclaración comercial, costeo, aprobación interna, emisión y aceptación del cliente.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('tarifas.ver')
                <a href="{{ route('admin.cotizaciones.parametros') }}" wire:navigate
                   class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Tarifas y parámetros</a>
            @endcan
            <a href="{{ route('admin.solicitudes.index') }}" wire:navigate
               class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Cola OP04</a>
        </div>
    </div>

    @if ($canManage)
        <div class="mt-5 rounded-lg border border-orange-200 bg-orange-50/60 p-4">
            <h2 class="text-sm font-semibold text-gray-900">Iniciar expediente de cotización</h2>
            <p class="mt-1 text-xs text-gray-600">
                Selecciona una solicitud recibida, en revisión o clasificada que aún no tenga cotización OP03.
            </p>
            <div class="mt-3 flex flex-wrap items-end gap-3">
                <div class="min-w-[20rem] flex-1">
                    <label class="mb-1 block text-xs text-gray-500">Solicitud</label>
                    <select wire:model="requestId" class="w-full rounded border-gray-300 text-sm">
                        <option value="">Selecciona una solicitud…</option>
                        @foreach ($pendingRequests as $pendingRequest)
                            <option value="{{ $pendingRequest->id }}">
                                {{ $pendingRequest->reference }} · {{ $pendingRequest->company?->name }} · {{ $pendingRequest->title }}
                            </option>
                        @endforeach
                    </select>
                    @error('requestId') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <button type="button" wire:click="startQuotation"
                        class="rounded bg-orange-600 px-4 py-2 text-sm font-medium text-white hover:bg-orange-700">
                    Iniciar cotización OP03
                </button>
            </div>
        </div>
    @endif

    <div class="mt-5 flex flex-wrap items-end gap-3">
        <div>
            <label class="mb-1 block text-xs text-gray-500">Estado</label>
            <select wire:model.live="status" class="rounded border-gray-300 text-sm">
                <option value="">Todos</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-xs text-gray-500">Empresa</label>
            <select wire:model.live="companyId" class="rounded border-gray-300 text-sm">
                <option value="">Todas</option>
                @foreach ($companies as $company)
                    <option value="{{ $company->id }}">{{ $company->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="min-w-[16rem] flex-1">
            <label class="mb-1 block text-xs text-gray-500">Buscar</label>
            <input type="search" wire:model.live.debounce.300ms="search"
                   placeholder="Referencia, título, solicitud o empresa"
                   class="w-full rounded border-gray-300 text-sm">
        </div>

        @if ($hasFilters)
            <button type="button"
                    wire:click="$set('status', ''); $set('companyId', ''); $set('search', '')"
                    class="text-sm text-gray-500 hover:text-gray-700">Limpiar filtros</button>
        @endif
    </div>

    <div class="mt-5 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Cotización</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Empresa</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Solicitud</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Servicio</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Estado</th>
                    <th class="px-4 py-2 text-right text-sm font-medium text-gray-500">Total cliente</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Vigencia</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($quotations as $quotation)
                    <tr wire:key="admin-quotation-{{ $quotation->id }}">
                        <td class="px-4 py-3 text-sm font-medium">
                            <a href="{{ route('admin.cotizaciones.show', $quotation) }}" wire:navigate
                               class="text-indigo-600 hover:underline">
                                {{ $quotation->reference }} · v{{ $quotation->version }}
                            </a>
                            <div class="text-xs text-gray-400">{{ $quotation->created_at?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $quotation->company?->name }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if ($quotation->serviceRequest)
                                <a href="{{ route('admin.solicitudes.show', $quotation->serviceRequest) }}" wire:navigate
                                   class="text-indigo-600 hover:underline">{{ $quotation->serviceRequest->reference }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $quotation->title }}</td>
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
                        <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-400">No hay cotizaciones registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $quotations->links() }}
    </div>
</div>
