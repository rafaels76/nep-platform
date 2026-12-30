<div class="p-6 max-w-6xl">
    <a href="{{ route('admin.cotizaciones.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">&larr; Volver a cotizaciones</a>

    <div class="mt-3">
        <h1 class="text-xl font-semibold">Tarifas y parámetros económicos · OP03</h1>
        <p class="mt-1 text-sm text-gray-500">
            Valores de referencia de F4 Control 045. Mientras estén en estado «Referencia» o «No autorizado» no deben
            usarse como precios vinculantes; Administración/Dirección deben validarlos y pasarlos a «Vigente».
        </p>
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

    <div class="mt-5 overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Código</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Concepto</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Honorario USD/HH</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Tarifa cliente USD/HH</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Porcentaje %</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Estado</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Fuente</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($rows as $index => $row)
                    <tr wire:key="rate-param-{{ $row['id'] }}">
                        <td class="px-4 py-3 text-xs text-gray-500">
                            <div class="font-medium text-gray-700">{{ $row['code'] }}</div>
                            <div>{{ $row['version'] }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $row['label'] }}</td>
                        <td class="px-4 py-3">
                            <input type="number" step="0.01" min="0" wire:model="rows.{{ $index }}.honorario_usd_hh"
                                   @disabled(! $canManage)
                                   class="w-28 rounded border-gray-300 text-sm">
                        </td>
                        <td class="px-4 py-3">
                            <input type="number" step="0.01" min="0" wire:model="rows.{{ $index }}.tarifa_usd_hh"
                                   @disabled(! $canManage)
                                   class="w-28 rounded border-gray-300 text-sm">
                        </td>
                        <td class="px-4 py-3">
                            <input type="number" step="0.01" min="0" max="100" wire:model="rows.{{ $index }}.percentage_pct"
                                   @disabled(! $canManage)
                                   class="w-24 rounded border-gray-300 text-sm">
                        </td>
                        <td class="px-4 py-3">
                            <select wire:model="rows.{{ $index }}.status" @disabled(! $canManage)
                                    class="rounded border-gray-300 text-sm">
                                @foreach ($statuses as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $row['source'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($canManage)
        <div class="mt-4">
            <button type="button" wire:click="save"
                    class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Guardar parámetros
            </button>
        </div>
    @endif
</div>
