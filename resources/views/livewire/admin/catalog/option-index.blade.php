<div class="p-6 max-w-4xl">
    <a href="{{ route('admin.catalogo.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">&larr; Volver al catálogo</a>

    <div class="mt-3">
        <h1 class="text-xl font-semibold">Opciones de filtro</h1>
        <p class="text-sm text-gray-500">Alcance, tipo de asistencia y clase de documento. Las opciones inactivas dejan de mostrarse en el catálogo.</p>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mt-4 rounded border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <section class="mt-6 rounded-lg border border-gray-200 bg-white p-4">
        <h2 class="text-sm font-semibold">{{ $editingId ? 'Editar opción' : 'Nueva opción' }}</h2>

        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs text-gray-500">Tipo</label>
                <select wire:model="type" class="w-full rounded border-gray-300 text-sm">
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('type') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="mb-1 block text-xs text-gray-500">Código</label>
                <input type="text" wire:model="code" class="w-full rounded border-gray-300 text-sm" placeholder="por_definir">
                @error('code') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="mb-1 block text-xs text-gray-500">Etiqueta</label>
                <input type="text" wire:model="label" class="w-full rounded border-gray-300 text-sm" placeholder="Por definir">
                @error('label') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="mb-1 block text-xs text-gray-500">Orden</label>
                <input type="number" min="0" max="9999" wire:model="sortOrder" class="w-full rounded border-gray-300 text-sm">
                @error('sortOrder') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="mt-3 flex gap-2">
            <button type="button" wire:click="save" class="rounded bg-indigo-600 px-3 py-1.5 text-sm text-white hover:bg-indigo-700">
                {{ $editingId ? 'Guardar cambios' : 'Agregar opción' }}
            </button>
            @if ($editingId)
                <button type="button" wire:click="cancelEdit" class="rounded border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                    Cancelar edición
                </button>
            @endif
        </div>
    </section>

    <div class="mt-6 space-y-4">
        @foreach ($types as $typeValue => $typeLabel)
            <section class="rounded-lg border border-gray-200 bg-white p-4">
                <h2 class="text-sm font-semibold">{{ $typeLabel }}</h2>

                <div class="mt-2 divide-y divide-gray-100">
                    @forelse (($optionsByType[$typeValue] ?? collect()) as $option)
                        <div class="flex flex-wrap items-center justify-between gap-2 py-2" wire:key="option-{{ $option->id }}">
                            <div class="text-sm">
                                {{ $option->label }}
                                <span class="ml-1 text-xs text-gray-400">{{ $option->code }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="toggleOption('{{ $option->id }}')"
                                        class="rounded border px-2 py-1 text-xs {{ $option->is_active ? 'border-green-300 text-green-700 hover:bg-green-50' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">
                                    {{ $option->is_active ? 'Activa' : 'Inactiva' }}
                                </button>
                                <button type="button" wire:click="edit('{{ $option->id }}')"
                                        class="text-xs text-indigo-600 hover:underline">Editar</button>
                            </div>
                        </div>
                    @empty
                        <p class="py-2 text-sm text-gray-400">Sin opciones para este tipo.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
</div>
