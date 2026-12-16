<div class="p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Administración del catálogo</h1>
            <p class="text-sm text-gray-500">Disponibilidad de familias, módulos y servicios. Los cambios no alteran solicitudes ya enviadas.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.catalogo.normas') }}" wire:navigate
               class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Normas y cláusulas</a>
            <a href="{{ route('admin.catalogo.opciones') }}" wire:navigate
               class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Opciones de filtro</a>
            @if ($module)
                <a href="{{ route('admin.catalogo.servicios.create', ['module' => $module->code]) }}" wire:navigate
                   class="rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">Nuevo servicio</a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    <div class="mt-6 space-y-4">
        @foreach ($families as $family)
            <section class="rounded-lg border border-gray-200 bg-white p-4" wire:key="admin-family-{{ $family->id }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-medium text-indigo-600">Familia {{ $family->code }}</span>
                        <h2 class="text-sm font-semibold">{{ $family->name }}</h2>
                    </div>
                    <button type="button" wire:click="toggleFamily('{{ $family->id }}')"
                            class="rounded border px-3 py-1 text-xs {{ $family->is_available ? 'border-green-300 text-green-700 hover:bg-green-50' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">
                        {{ $family->is_available ? 'Disponible' : 'No disponible' }}
                    </button>
                </div>

                <div class="mt-3 grid gap-2 md:grid-cols-2">
                    @foreach ($family->modules as $familyModule)
                        <div class="rounded border {{ $module?->id === $familyModule->id ? 'border-indigo-300 bg-indigo-50/40' : 'border-gray-100' }} p-3"
                             wire:key="admin-module-{{ $familyModule->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="text-xs text-gray-500">{{ $familyModule->code }}</div>
                                    <div class="text-sm font-medium">{{ $familyModule->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $familyModule->offerings_count }} servicios</div>
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    <button type="button" wire:click="selectModule('{{ $familyModule->id }}')"
                                            class="rounded border border-indigo-200 px-2 py-1 text-xs text-indigo-700 hover:bg-indigo-50">
                                        Servicios
                                    </button>
                                    <button type="button" wire:click="toggleModule('{{ $familyModule->id }}')"
                                            class="rounded border px-2 py-1 text-xs {{ $familyModule->is_available ? 'border-green-300 text-green-700 hover:bg-green-50' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">
                                        {{ $familyModule->is_available ? 'Disponible' : 'No disponible' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    @if ($module)
        <section class="mt-8 rounded-lg border border-gray-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-lg font-semibold">{{ $module->code }} · {{ $module->name }}</h2>
                    <p class="text-sm text-gray-500">{{ $module->family?->name }}</p>
                </div>
                <a href="{{ route('admin.catalogo.servicios.create', ['module' => $module->code]) }}" wire:navigate
                   class="rounded border border-indigo-300 px-3 py-1.5 text-sm text-indigo-700 hover:bg-indigo-50">
                    Agregar servicio
                </a>
            </div>

            @forelse ($module->components as $component)
                <div class="mt-5" wire:key="admin-component-{{ $component->id }}">
                    <div class="flex items-baseline gap-2">
                        <span class="rounded bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700">{{ $component->code }}</span>
                        <h3 class="text-sm font-semibold">{{ $component->name }}</h3>
                    </div>

                    <div class="mt-2 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead>
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Código</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Servicio</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Estado</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @forelse ($component->offerings as $offering)
                                    <tr wire:key="admin-offering-{{ $offering->id }}">
                                        <td class="px-3 py-2 text-xs text-gray-500">{{ $offering->code }}</td>
                                        <td class="px-3 py-2 text-sm">
                                            {{ $offering->name }}
                                            @if ($offering->is_other)
                                                <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[11px] text-amber-700">Otro</span>
                                            @endif
                                            @if ($offering->description)
                                                <div class="text-xs text-gray-400">{{ $offering->description }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-sm">
                                            <button type="button" wire:click="toggleOffering('{{ $offering->id }}')"
                                                    class="rounded border px-2 py-1 text-xs {{ $offering->is_available ? 'border-green-300 text-green-700 hover:bg-green-50' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">
                                                {{ $offering->is_available ? 'Disponible' : 'No disponible' }}
                                            </button>
                                        </td>
                                        <td class="px-3 py-2 text-right text-sm">
                                            <a href="{{ route('admin.catalogo.servicios.edit', $offering) }}" wire:navigate
                                               class="text-indigo-600 hover:underline">Editar</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-3 py-3 text-sm text-gray-400">Sin servicios en este componente.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <p class="mt-4 text-sm text-gray-400">Este módulo aún no tiene componentes configurados.</p>
            @endforelse
        </section>
    @endif
</div>
