<div class="p-6 max-w-6xl">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold">Catálogo de servicios</h1>
        <p class="mt-1 text-sm text-gray-500">
            Explora las familias y módulos de NEP. Navegar por el catálogo no crea solicitudes, casos ni contratos.
        </p>
    </div>

    @unless ($canCreateRequests)
        <div class="mb-6 rounded border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
            Puedes consultar el catálogo. Para enviar un requerimiento necesitas un usuario vinculado a una empresa activa.
        </div>
    @endunless

    <div class="space-y-4">
        @foreach ($families as $family)
            <section class="rounded-lg border border-gray-200 bg-white p-5" wire:key="family-{{ $family->id }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-indigo-600">Familia {{ $family->code }}</p>
                        <h2 class="text-lg font-semibold">{{ $family->name }}</h2>
                        @if ($family->description)
                            <p class="mt-1 text-sm text-gray-500">{{ $family->description }}</p>
                        @endif
                    </div>
                    @unless ($family->is_available)
                        <span class="rounded bg-gray-100 px-2 py-1 text-xs text-gray-500">Próximamente</span>
                    @endunless
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($family->modules as $module)
                        @if ($family->is_available && $module->is_available)
                            <a href="{{ route('catalogo.show', ['family' => $family, 'module' => $module]) }}"
                               wire:navigate
                               class="rounded border border-indigo-100 bg-indigo-50/50 p-3 transition hover:border-indigo-300 hover:bg-indigo-50">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-indigo-600">{{ $module->code }}</span>
                                    <span class="rounded bg-green-100 px-2 py-0.5 text-[11px] text-green-700">Disponible</span>
                                </div>
                                <div class="mt-1 text-sm font-medium text-gray-900">{{ $module->name }}</div>
                                <div class="mt-1 text-xs text-gray-500">
                                    {{ $module->offerings_count }} servicio{{ $module->offerings_count === 1 ? '' : 's' }} configurado{{ $module->offerings_count === 1 ? '' : 's' }}
                                </div>
                            </a>
                        @else
                            <div class="rounded border border-gray-200 bg-gray-50 p-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-gray-500">{{ $module->code }}</span>
                                    <span class="rounded bg-gray-200 px-2 py-0.5 text-[11px] text-gray-600">Próximamente</span>
                                </div>
                                <div class="mt-1 text-sm font-medium text-gray-700">{{ $module->name }}</div>
                                <div class="mt-1 text-xs text-gray-400">Aún no habilitado para solicitudes.</div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
