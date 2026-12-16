<div class="p-6 max-w-5xl">
    <a href="{{ route('catalogo.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">&larr; Volver al catálogo</a>

    <div class="mt-3">
        <p class="text-xs font-medium uppercase tracking-wide text-indigo-600">
            Familia {{ $family->code }} · {{ $family->name }}
        </p>
        <h1 class="text-2xl font-semibold">{{ $module->code }} · {{ $module->name }}</h1>
        <p class="mt-1 text-sm text-gray-500">
            Selecciona uno o varios servicios, ajusta el alcance si lo conoces, o describe tu necesidad con tus propias palabras.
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

    @unless ($canCreateRequests)
        <div class="mt-4 rounded border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
            Puedes consultar este módulo. Para enviar un requerimiento necesitas un usuario vinculado a una empresa activa.
        </div>
    @endunless

    @if ($step === 'selection')
        <div class="mt-6 space-y-6">
            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <label for="free-text" class="block text-sm font-semibold text-gray-900">
                    Cuéntanos qué necesitas
                </label>
                <p class="mt-1 text-xs text-gray-500">
                    Este campo siempre está disponible. Puedes enviar tu requerimiento sin seleccionar servicios.
                </p>
                <textarea id="free-text"
                          rows="5"
                          wire:model="freeText"
                          placeholder="Describe la situación, el servicio esperado, el alcance o cualquier detalle útil..."
                          class="mt-3 w-full rounded border-gray-300 text-sm"></textarea>
                @error('freeText') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-gray-900">Filtros opcionales</h2>
                <p class="mt-1 text-xs text-gray-500">
                    Si no conoces algún dato, déjalo en «Por definir». No son obligatorios.
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Alcance</label>
                        <select wire:model="scope" class="w-full rounded border-gray-300 text-sm">
                            <option value="">Por definir</option>
                            @foreach ($scopeOptions as $option)
                                <option value="{{ $option->code }}">{{ $option->label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Tipo de asistencia</label>
                        <select wire:model="assistanceType" class="w-full rounded border-gray-300 text-sm">
                            <option value="">Por definir</option>
                            @foreach ($assistanceOptions as $option)
                                <option value="{{ $option->code }}">{{ $option->label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Norma</label>
                        <select wire:model.live="normId" class="w-full rounded border-gray-300 text-sm">
                            <option value="">Por definir</option>
                            @foreach ($norms as $norm)
                                <option value="{{ $norm->id }}">{{ $norm->code }} — {{ $norm->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Edición</label>
                        <select wire:model.live="editionId" class="w-full rounded border-gray-300 text-sm">
                            <option value="">Por definir</option>
                            @foreach ($editionOptions as $edition)
                                <option value="{{ $edition->id }}">{{ $edition->label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Cláusula</label>
                        <select wire:model="clauseId" class="w-full rounded border-gray-300 text-sm">
                            <option value="">Por definir</option>
                            @foreach ($clauseOptions as $clause)
                                <option value="{{ $clause->id }}">{{ $clause->code }} — {{ $clause->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Clase de documento</label>
                        <select wire:model="documentClass" class="w-full rounded border-gray-300 text-sm">
                            <option value="">Por definir</option>
                            @foreach ($documentOptions as $option)
                                <option value="{{ $option->code }}">{{ $option->label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            <section class="space-y-5">
                @foreach ($components as $component)
                    @if ($component->offerings->isNotEmpty())
                        <div class="rounded-lg border border-gray-200 bg-white p-5" wire:key="component-{{ $component->id }}">
                            <div class="flex items-baseline gap-2">
                                <span class="rounded bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700">{{ $component->code }}</span>
                                <h2 class="text-sm font-semibold text-gray-900">{{ $component->name }}</h2>
                            </div>
                            @if ($component->description)
                                <p class="mt-1 text-xs text-gray-500">{{ $component->description }}</p>
                            @endif

                            <div class="mt-3 space-y-2">
                                @foreach ($component->offerings as $offering)
                                    <div class="rounded border border-gray-100 p-3" wire:key="offering-{{ $offering->id }}">
                                        <label class="flex items-start gap-3">
                                            <input type="checkbox"
                                                   value="{{ $offering->id }}"
                                                   wire:model.live="selected"
                                                   @disabled(! $canCreateRequests)
                                                   class="mt-1 rounded border-gray-300 text-indigo-600">
                                            <span>
                                                <span class="block text-sm font-medium text-gray-900">{{ $offering->name }}</span>
                                                @if ($offering->description)
                                                    <span class="mt-0.5 block text-xs text-gray-500">{{ $offering->description }}</span>
                                                @endif
                                            </span>
                                        </label>

                                        @if ($canCreateRequests && in_array($offering->id, $selected, true))
                                            <div class="mt-3 pl-7">
                                                <label class="mb-1 block text-xs font-medium text-gray-500">Detalle para este servicio (opcional)</label>
                                                <textarea rows="2"
                                                          wire:model="details.{{ $offering->id }}"
                                                          class="w-full rounded border-gray-300 text-sm"
                                                          placeholder="Alcance, entregable o condición particular de este servicio..."></textarea>
                                                @error('details.'.$offering->id) <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </section>

            <div class="rounded-lg border border-indigo-100 bg-indigo-50 px-4 py-3 text-xs text-indigo-800">
                Navegar y seleccionar no crea nada. La solicitud queda registrada solo cuando confirmas «Enviar requerimiento» en el paso de revisión.
            </div>

            @if ($canCreateRequests)
                <div class="flex justify-end">
                    <button type="button"
                            wire:click="review"
                            class="rounded bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        Revisar solicitud
                    </button>
                </div>
            @endif
        </div>
    @else
        <div class="mt-6 space-y-6">
            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-lg font-semibold">Revisa tu solicitud</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Empresa: <span class="font-medium text-gray-800">{{ auth()->user()->activeCompany()?->name ?? '—' }}</span>
                    · Solicitante: <span class="font-medium text-gray-800">{{ auth()->user()->name }}</span>
                </p>

                <div class="mt-4">
                    <h3 class="text-sm font-semibold text-gray-900">Servicios seleccionados</h3>
                    @forelse ($selectedOfferings as $offering)
                        <div class="mt-2 rounded border border-gray-100 p-3">
                            <div class="text-sm font-medium">
                                @if ($offering->component)
                                    <span class="text-gray-500">{{ $offering->component->code }} ·</span>
                                @endif
                                {{ $offering->name }}
                            </div>
                            @if (! empty($details[$offering->id]))
                                <div class="mt-1 text-xs text-gray-600">{{ $details[$offering->id] }}</div>
                            @endif
                        </div>
                    @empty
                        <p class="mt-2 text-sm text-gray-400">No seleccionaste servicios; la solicitud se enviará como requerimiento abierto.</p>
                    @endforelse
                </div>

                @if (trim($freeText) !== '')
                    <div class="mt-4">
                        <h3 class="text-sm font-semibold text-gray-900">Tu descripción</h3>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ $freeText }}</p>
                    </div>
                @endif

                <div class="mt-4">
                    <h3 class="text-sm font-semibold text-gray-900">Filtros</h3>
                    <dl class="mt-2 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs text-gray-500">Alcance</dt><dd>{{ $filterSnapshot['scope_label'] ?? 'Por definir' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Tipo de asistencia</dt><dd>{{ $filterSnapshot['assistance_type_label'] ?? 'Por definir' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Norma</dt><dd>{{ $selectedNorm?->code ?? 'Por definir' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Edición</dt><dd>{{ $selectedEdition?->label ?? 'Por definir' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Cláusula</dt><dd>{{ $clauseOptions->firstWhere('id', $clauseId)?->code ?? 'Por definir' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Clase de documento</dt><dd>{{ $filterSnapshot['document_class_label'] ?? 'Por definir' }}</dd></div>
                    </dl>
                </div>
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-gray-900">Archivos adjuntos</h2>
                <p class="mt-1 text-xs text-gray-500">
                    Hasta 5 archivos, 10 MB cada uno. Formatos: PDF, Word, Excel, imágenes o ZIP.
                </p>

                <input type="file"
                       wire:model="attachments"
                       multiple
                       class="mt-3 block w-full text-sm text-gray-600">
                <div wire:loading wire:target="attachments" class="mt-1 text-xs text-indigo-600">Cargando archivos...</div>

                @error('attachments') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror
                @error('attachments.*') <span class="mt-1 block text-xs text-red-500">{{ $message }}</span> @enderror

                @if (count($attachments) > 0)
                    <ul class="mt-3 space-y-1 text-sm text-gray-600">
                        @foreach ($attachments as $file)
                            <li wire:key="attachment-{{ $loop->index }}">• {{ $file->getClientOriginalName() }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                Al enviar se registra únicamente un requerimiento. No se crea un Caso Operacional, contrato, precio ni asignación automática.
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" wire:click="back" class="text-sm text-gray-500 hover:text-gray-700">
                    &larr; Volver a editar
                </button>

                <div class="flex gap-2">
                    <button type="button"
                            wire:click="cancel"
                            wire:confirm="¿Cancelar la solicitud? No se guardará ningún registro."
                            class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                        Cancelar
                    </button>
                    <button type="button"
                            wire:click="submit"
                            wire:loading.attr="disabled"
                            class="rounded bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
                        Enviar requerimiento
                    </button>
                </div>
            </div>
            @error('submit') <div class="text-sm text-red-600">{{ $message }}</div> @enderror
        </div>
    @endif
</div>
