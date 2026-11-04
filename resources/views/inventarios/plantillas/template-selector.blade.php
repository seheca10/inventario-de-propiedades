<div class="max-w-4xl mx-auto p-6">
    <div class="bg-white rounded-lg shadow-lg p-6">
        
        {{-- Header --}}
        <div class="mb-6 pb-4 border-b">
            <h2 class="text-2xl font-bold text-gray-800">📋 Seleccionar Plantilla de Inspección</h2>
            <p class="text-gray-600 text-sm mt-2">
                Elige una plantilla predefinida para pre-cargar las secciones automáticamente
            </p>
        </div>

        {{-- Mensajes de sesión --}}
        @if (session()->has('message'))
            <div class="mb-4 bg-green-50 border-l-4 border-green-500 p-4 rounded">
                <p class="text-green-700">{{ session('message') }}</p>
            </div>
        @endif

        @if (session()->has('warning'))
            <div class="mb-4 bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded">
                <p class="text-yellow-700">{{ session('warning') }}</p>
            </div>
        @endif

        @if (session()->has('error'))
            <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded">
                <p class="text-red-700">{{ session('error') }}</p>
            </div>
        @endif

        {{-- Selección de tipo de propiedad --}}
        <div class="mb-6">
            <label class="block text-sm font-semibold text-gray-700 mb-3">
                1️⃣ Tipo de Propiedad
            </label>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @foreach($tiposDisponibles as $tipo)
                    <label class="flex items-center p-3 border-2 rounded-lg cursor-pointer transition"
                        :class="@this.tipoPropiedad === '{{ $tipo }}' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300'">
                        <input 
                            type="radio" 
                            wire:model="tipoPropiedad"
                            value="{{ $tipo }}"
                            class="mr-3"
                        />
                        <span class="font-medium text-gray-800">{{ $tipo }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- Selección de plantilla --}}
        <div class="mb-6">
            <label class="block text-sm font-semibold text-gray-700 mb-3">
                2️⃣ Plantilla ({{ count($templatesDisponibles) }} disponible{{ count($templatesDisponibles) !== 1 ? 's' : '' }})
            </label>

            @if(count($templatesDisponibles) > 0)
                <div class="space-y-2">
                    @foreach($templatesDisponibles as $template)
                        <label class="flex items-start p-4 border-2 rounded-lg cursor-pointer transition hover:shadow-md"
                            :class="@this.templateSeleccionada === {{ $template['id'] }} ? 'border-blue-500 bg-blue-50' : 'border-gray-200'">
                            <input 
                                type="radio" 
                                wire:model="templateSeleccionada"
                                value="{{ $template['id'] }}"
                                class="mt-1 mr-4"
                            />
                            <div class="flex-1">
                                <h3 class="font-semibold text-gray-800">{{ $template['nombre'] }}</h3>
                                <div class="text-sm text-gray-600 mt-1 space-y-1">
                                    <p>📌 Subtipo: <strong>{{ $template['subtipo'] ?? 'Personalizada' }}</strong></p>
                                    <p>📊 Secciones: <strong>{{ $template['secciones_count'] }}</strong></p>
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            @else
                <div class="bg-gray-50 border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
                    <p class="text-gray-600">❌ No hay plantillas disponibles para <strong>{{ $tipoPropiedad }}</strong></p>
                    <p class="text-gray-500 text-sm mt-2">
                        <a href="{{ route('templates.create') }}" class="text-blue-600 hover:underline">
                            Crea una nueva plantilla
                        </a>
                    </p>
                </div>
            @endif
        </div>

        {{-- Resumen de plantilla cargada --}}
        @if($templateCargada)
            <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-6 rounded">
                <h3 class="font-bold text-green-900 mb-3">✓ Plantilla Cargada</h3>
                <div class="space-y-2 text-sm text-green-800">
                    <p><strong>Nombre:</strong> {{ $templateData['nombre'] }}</p>
                    <p><strong>Tipo:</strong> {{ $templateData['tipo_propiedad'] }}</p>
                    <p><strong>Secciones:</strong> {{ count($templateData['secciones']) }}</p>
                    <p><strong>Habitaciones:</strong> {{ $templateData['habitaciones_adicionales'] }}</p>
                    <p><strong>Baños:</strong> {{ $templateData['banos_adicionales'] }}</p>
                </div>

                {{-- Detalles de secciones --}}
                <details class="mt-4 cursor-pointer">
                    <summary class="font-semibold text-green-900 hover:text-green-700">
                        Ver secciones cargadas ({{ count($templateData['secciones']) }})
                    </summary>
                    <div class="mt-3 space-y-2 text-xs">
                        @foreach($templateData['secciones'] as $index => $seccion)
                            <div class="bg-white p-2 rounded border border-green-200">
                                <p class="font-medium">{{ $index + 1 }}. {{ $seccion['titulo'] }}</p>
                                <p class="text-gray-600">{{ count($seccion['campos'] ?? []) }} campos</p>
                            </div>
                        @endforeach
                    </div>
                </details>
            </div>
        @endif

        {{-- Botones de acción --}}
        <div class="flex gap-4 justify-between pt-6 border-t">
            <button 
                wire:click="limpiarTemplate"
                @if(!$templateCargada) disabled @endif
                class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition disabled:opacity-50 disabled:cursor-not-allowed"
            >
                🔄 Descartar
            </button>

            <div class="flex gap-2">
                <a 
                    href="{{ route('templates.index') }}"
                    class="px-6 py-2 border border-blue-600 text-blue-600 rounded-lg font-semibold hover:bg-blue-50 transition"
                >
                    📋 Administrar Plantillas
                </a>
                <button 
                    wire:click="seleccionarTemplate"
                    :disabled="!@this.templateSeleccionada || @this.templateCargada"
                    class="px-6 py-2 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-lg font-semibold hover:shadow-lg transition disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    ✨ Cargar Plantilla
                </button>
            </div>
        </div>

    </div>

    {{-- Si ya hay plantilla cargada, mostrar el formulario de inspección --}}
    @if($templateCargada)
        <div class="mt-8">
            {{-- Aquí irá el formulario dinámico que use las secciones de $templateData --}}
            {{-- Por ahora es placeholder --}}
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                <p class="text-blue-700">
                    🎯 El formulario de inspección se cargará aquí basado en la plantilla seleccionada
                </p>
            </div>
        </div>
    @endif
</div>