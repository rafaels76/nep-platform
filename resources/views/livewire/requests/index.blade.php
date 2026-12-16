<div class="p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Solicitudes de servicio</h1>
            <p class="text-sm text-gray-500">
                Requerimientos enviados desde el catálogo.
                @if ($company)
                    Empresa activa: <span class="font-medium">{{ $company->name }}</span>
                @endif
            </p>
        </div>
        <a href="{{ route('catalogo.index') }}" wire:navigate
           class="rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
            Ir al catálogo
        </a>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-700">
            {{ session('status') }}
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

        <div class="min-w-[16rem] flex-1">
            <label class="mb-1 block text-xs text-gray-500">Buscar</label>
            <input type="search" wire:model.live.debounce.300ms="search"
                   placeholder="Referencia, título o texto"
                   class="w-full rounded border-gray-300 text-sm">
        </div>

        @if ($hasFilters)
            <button type="button"
                    wire:click="$set('status', ''); $set('search', '')"
                    class="text-sm text-gray-500 hover:text-gray-700">
                Limpiar filtros
            </button>
        @endif
    </div>

    <div class="mt-5 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Referencia</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Solicitud</th>
                    @if (auth()->user()->isAdmin())
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Empresa</th>
                    @endif
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Servicios</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Estado</th>
                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-500">Fecha</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($requests as $serviceRequest)
                    <tr wire:key="request-{{ $serviceRequest->id }}">
                        <td class="px-4 py-3 text-sm font-medium">
                            <a href="{{ route('solicitudes.show', $serviceRequest) }}" wire:navigate class="text-indigo-600 hover:underline">
                                {{ $serviceRequest->reference }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            {{ $serviceRequest->title }}
                            <div class="text-xs text-gray-400">{{ $serviceRequest->creator?->name }}</div>
                        </td>
                        @if (auth()->user()->isAdmin())
                            <td class="px-4 py-3 text-sm">{{ $serviceRequest->company?->name }}</td>
                        @endif
                        <td class="px-4 py-3 text-sm">{{ $serviceRequest->selections_count }}</td>
                        <td class="px-4 py-3 text-sm">
                            <span class="rounded px-2 py-1 text-xs {{ $serviceRequest->status->badgeClasses() }}">
                                {{ $serviceRequest->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">
                            {{ $serviceRequest->created_at?->timezone('America/Caracas')->format('d/m/Y H:i') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="px-4 py-8 text-center text-sm text-gray-400">
                            No hay solicitudes que coincidan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $requests->links() }}
    </div>
</div>
