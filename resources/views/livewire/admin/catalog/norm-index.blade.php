<div class="p-6 max-w-5xl">
    <a href="{{ route('admin.catalogo.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">&larr; Volver al catálogo</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Normas, ediciones y cláusulas</h1>
            <p class="text-sm text-gray-500">Estos datos alimentan los filtros opcionales del catálogo. Desactivar no borra el historial.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mt-4 rounded border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <section class="rounded-lg border border-gray-200 bg-white p-4">
            <h2 class="text-sm font-semibold">Nueva norma</h2>
            <div class="mt-3 space-y-3">
                <div>
                    <label class="mb-1 block text-xs text-gray-500">Código</label>
                    <input type="text" wire:model="normCode" class="w-full rounded border-gray-300 text-sm" placeholder="ISO 9001">
                    @error('normCode') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-xs text-gray-500">Nombre</label>
                    <input type="text" wire:model="normName" class="w-full rounded border-gray-300 text-sm">
                    @error('normName') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
                <button type="button" wire:click="addNorm" class="rounded bg-indigo-600 px-3 py-1.5 text-sm text-white hover:bg-indigo-700">Agregar norma</button>
            </div>
        </section>

        <section class="rounded-lg border border-gray-200 bg-white p-4">
            <h2 class="text-sm font-semibold">Nueva edición</h2>
            <div class="mt-3 space-y-3">
                <div>
                    <label class="mb-1 block text-xs text-gray-500">Norma</label>
                    <select wire:model="editionNormId" class="w-full rounded border-gray-300 text-sm">
                        <option value="">Selecciona una norma</option>
                        @foreach ($norms as $norm)
                            <option value="{{ $norm->id }}">{{ $norm->code }}</option>
                        @endforeach
                    </select>
                    @error('editionNormId') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-xs text-gray-500">Etiqueta</label>
                    <input type="text" wire:model="editionLabel" class="w-full rounded border-gray-300 text-sm" placeholder="ISO 9001:2015">
                    @error('editionLabel') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-xs text-gray-500">Año</label>
                    <input type="number" wire:model="editionYear" class="w-full rounded border-gray-300 text-sm" placeholder="2015">
                    @error('editionYear') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
                <button type="button" wire:click="addEdition" class="rounded bg-indigo-600 px-3 py-1.5 text-sm text-white hover:bg-indigo-700">Agregar edición</button>
            </div>
        </section>

        <section class="rounded-lg border border-gray-200 bg-white p-4">
            <h2 class="text-sm font-semibold">Nueva cláusula</h2>
            <div class="mt-3 space-y-3">
                <div>
                    <label class="mb-1 block text-xs text-gray-500">Edición</label>
                    <select wire:model="clauseEditionId" class="w-full rounded border-gray-300 text-sm">
                        <option value="">Selecciona una edición</option>
                        @foreach ($allEditions as $edition)
                            <option value="{{ $edition->id }}">{{ $edition->norm?->code }} · {{ $edition->label }}</option>
                        @endforeach
                    </select>
                    @error('clauseEditionId') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-xs text-gray-500">Código</label>
                    <input type="text" wire:model="clauseCode" class="w-full rounded border-gray-300 text-sm" placeholder="8">
                    @error('clauseCode') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-xs text-gray-500">Título</label>
                    <input type="text" wire:model="clauseTitle" class="w-full rounded border-gray-300 text-sm" placeholder="Operación">
                    @error('clauseTitle') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
                <button type="button" wire:click="addClause" class="rounded bg-indigo-600 px-3 py-1.5 text-sm text-white hover:bg-indigo-700">Agregar cláusula</button>
            </div>
        </section>
    </div>

    <div class="mt-8 space-y-4">
        @foreach ($norms as $norm)
            <section class="rounded-lg border border-gray-200 bg-white p-4" wire:key="admin-norm-{{ $norm->id }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold">{{ $norm->code }} — {{ $norm->name }}</h2>
                        <span class="text-xs text-gray-400">{{ $norm->editions->count() }} ediciones</span>
                    </div>
                    <button type="button" wire:click="toggleNorm('{{ $norm->id }}')"
                            class="rounded border px-3 py-1 text-xs {{ $norm->is_active ? 'border-green-300 text-green-700 hover:bg-green-50' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">
                        {{ $norm->is_active ? 'Activa' : 'Inactiva' }}
                    </button>
                </div>

                @foreach ($norm->editions as $edition)
                    <div class="mt-3 rounded border border-gray-100 p-3" wire:key="admin-edition-{{ $edition->id }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-sm font-medium">{{ $edition->label }} @if($edition->year)<span class="text-xs text-gray-400">({{ $edition->year }})</span>@endif</div>
                            <button type="button" wire:click="toggleEdition('{{ $edition->id }}')"
                                    class="rounded border px-2 py-1 text-xs {{ $edition->is_active ? 'border-green-300 text-green-700 hover:bg-green-50' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">
                                {{ $edition->is_active ? 'Activa' : 'Inactiva' }}
                            </button>
                        </div>

                        <div class="mt-2 flex flex-wrap gap-2">
                            @forelse ($edition->clauses as $clause)
                                <button type="button" wire:click="toggleClause('{{ $clause->id }}')"
                                        title="Activar o desactivar cláusula"
                                        class="rounded border px-2 py-1 text-xs {{ $clause->is_active ? 'border-indigo-200 bg-indigo-50 text-indigo-700' : 'border-gray-200 bg-gray-50 text-gray-400 line-through' }}">
                                    {{ $clause->code }} · {{ $clause->title }}
                                </button>
                            @empty
                                <span class="text-xs text-gray-400">Sin cláusulas.</span>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
</div>
