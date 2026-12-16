<div class="p-6 max-w-2xl">
    <a href="{{ route('admin.catalogo.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">&larr; Volver al catálogo</a>

    <h1 class="mt-3 text-xl font-semibold">{{ $offering ? 'Editar servicio' : 'Nuevo servicio' }}</h1>
    <p class="text-sm text-gray-500">El código identifica el servicio en las solicitudes históricas y no debería cambiarse después de usarlo.</p>

    <form wire:submit="save" class="mt-6 space-y-4 rounded-lg border border-gray-200 bg-white p-5">
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Módulo</label>
            <select wire:model.live="moduleId" class="w-full rounded border-gray-300 text-sm">
                @foreach ($modules as $module)
                    <option value="{{ $module->id }}">{{ $module->code }} — {{ $module->name }}</option>
                @endforeach
            </select>
            @error('moduleId') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Componente</label>
            <select wire:model="componentId" class="w-full rounded border-gray-300 text-sm">
                <option value="">Sin componente</option>
                @foreach ($components as $component)
                    <option value="{{ $component->id }}">{{ $component->code }} — {{ $component->name }}</option>
                @endforeach
            </select>
            @error('componentId') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Código</label>
            <input type="text" wire:model="code" class="w-full rounded border-gray-300 text-sm" placeholder="01-01-A-04">
            @error('code') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Nombre</label>
            <input type="text" wire:model="name" class="w-full rounded border-gray-300 text-sm">
            @error('name') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Descripción</label>
            <textarea rows="3" wire:model="description" class="w-full rounded border-gray-300 text-sm"></textarea>
            @error('description') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Orden</label>
                <input type="number" min="0" max="9999" wire:model="sortOrder" class="w-full rounded border-gray-300 text-sm">
                @error('sortOrder') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
            </div>
            <div class="space-y-2 pt-6 text-sm">
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model="isAvailable" class="rounded border-gray-300 text-indigo-600">
                    Disponible en el catálogo
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model="isOther" class="rounded border-gray-300 text-indigo-600">
                    Es la opción «Otro / No estoy seguro»
                </label>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('admin.catalogo.index') }}" wire:navigate class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Cancelar</a>
            <button type="submit" class="rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                {{ $offering ? 'Guardar cambios' : 'Crear servicio' }}
            </button>
        </div>
    </form>
</div>
