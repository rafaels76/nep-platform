<div class="p-6 max-w-4xl">
    <a href="{{ route('solicitudes.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">&larr; Volver a solicitudes</a>

    @if (session('status'))
        <div class="mt-4 rounded border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    <div class="mt-4 rounded-lg border border-gray-200 bg-white p-6">
        <x-service-request-detail :service-request="$serviceRequest" />
    </div>
</div>
