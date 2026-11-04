<div>
    <div class="sm:mx-auto sm:w-full sm:max-w-xl">
        <div class="bg-white py-8 px-6 shadow-[0_8px_30px_rgb(0,0,0,0.04)] rounded-2xl border border-gray-100 sm:px-10">
            <form wire:submit.prevent="submit" class="space-y-6">

                {{-- CÉDULA --}}
                <div>
                    <label for="tenant_document_number" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                        Número de cédula
                        <span class="text-red-600">*</span>
                    </label>

                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>

                        <input
                            type="text"
                            wire:model="tenant_document_number"
                            id="tenant_document_number"
                            class="block w-full pl-11 pr-4 py-3.5 border border-gray-200 rounded-xl bg-gray-50/50 text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 focus:bg-white transition-all text-sm"
                            placeholder="Ej. 2964565"
                            autocomplete="off"
                            {{ $cedulaValidada ? 'readonly' : '' }}
                        >
                    </div>

                    @error('tenant_document_number')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    @if ($cedulaValidada && $existTenant === true)
                        <div class="mt-3 flex items-center gap-2 px-4 py-3 rounded-xl bg-green-50 border border-green-100">
                            <svg class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>

                            <div>
                                <p class="text-sm font-semibold text-green-700">Inquilino encontrado</p>
                                <p class="text-xs text-green-600">Hemos identificado tus datos correctamente.</p>
                            </div>
                        </div>
                    @endif

                    @if ($cedulaValidada && $existTenant === false)
                        <div class="mt-3 flex items-center gap-2 px-4 py-3 rounded-xl bg-blue-50 border border-blue-100">
                            <svg class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 20a8 8 0 100-16 8 8 0 000 16z" />
                            </svg>

                            <div>
                                <p class="text-sm font-semibold text-blue-700">No encontramos tus datos</p>
                                <p class="text-xs text-blue-600">Completa la información para continuar.</p>
                            </div>
                        </div>
                    @endif

                    @if (!$cedulaValidada)
                        <div class="mt-4">
                            <button
                                type="button"
                                wire:click="validarCedula"
                                wire:loading.attr="disabled"
                                class="w-full flex justify-center items-center space-x-3 py-3.5 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-[#002855] hover:bg-[#001f42] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-600 transition-all active:scale-[0.99] cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                            >
                                <span wire:loading.remove wire:target="validarCedula">
                                    Continuar
                                </span>

                                <span wire:loading wire:target="validarCedula">
                                    Validando cédula...
                                </span>
                            </button>
                        </div>
                    @endif
                </div>

                @if ($cedulaValidada)

                    {{-- DATOS DEL NUEVO INQUILINO --}}
                    @if ($existTenant === false)
                        <div class="space-y-5">
                            <div>
                                <h3 class="text-sm font-bold text-gray-800">Información de contacto</h3>
                                <p class="text-xs text-gray-500 mt-1">
                                    Estos datos serán utilizados para comunicarnos contigo.
                                </p>
                            </div>

                            <div>
                                <label for="tenant_name" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                    Nombre completo
                                    <span class="text-red-600">*</span>
                                </label>

                                <input
                                    type="text"
                                    wire:model="tenant_name"
                                    id="tenant_name"
                                    class="block w-full px-4 py-3.5 border border-gray-200 rounded-xl bg-gray-50/50 text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 focus:bg-white transition-all text-sm"
                                    placeholder="Ej. Juan Pérez"
                                >

                                @error('tenant_name')
                                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <label for="tenant_phone" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                        Número de WhatsApp
                                        <span class="text-red-600">*</span>
                                    </label>

                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                            <span class="text-sm font-semibold text-gray-400">+57</span>
                                        </div>

                                        <input
                                            type="tel"
                                            wire:model="tenant_phone"
                                            id="tenant_phone"
                                            class="block w-full pl-14 pr-4 py-3.5 border border-gray-200 rounded-xl bg-gray-50/50 text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 focus:bg-white transition-all text-sm"
                                            placeholder="300 123 4567"
                                        >
                                    </div>

                                    @error('tenant_phone')
                                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="tenant_email" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                        Correo electrónico
                                        <span class="text-red-600">*</span>
                                    </label>

                                    <input
                                        type="email"
                                        wire:model="tenant_email"
                                        id="tenant_email"
                                        class="block w-full px-4 py-3.5 border border-gray-200 rounded-xl bg-gray-50/50 text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 focus:bg-white transition-all text-sm"
                                        placeholder="usuario@correo.com"
                                    >

                                    @error('tenant_email')
                                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- CONDOMINIO Y APARTAMENTO --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                        <div>
                            <label for="condominiumID" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Condominio
                                <span class="text-red-600">*</span>
                            </label>

                            <select
                                wire:model.live="condominiumID"
                                id="condominiumID"
                                class="block w-full px-4 py-3.5 border border-gray-200 rounded-xl bg-gray-50/50 text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 focus:bg-white transition-all text-sm"
                            >
                                <option value="">Selecciona una categoría</option>

                                @foreach ($condominiums as $cond)
                                    <option value="{{ $cond->id }}">{{ ucfirst($cond->nombre) }}</option>
                                @endforeach
                            </select>

                            @error('condominiumID')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="bloque" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Bloque
                                <span class="text-red-600">*</span>
                            </label>

                            <input
                                type="text"
                                wire:model='bloque'
                                class="block w-full px-4 py-3.5 border border-gray-200 rounded-xl bg-gray-50/50 text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 focus:bg-white transition-all text-sm"
                                id="bloque"
                                placeholder="Eje: 2"
                            >

                            @error('bloque')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        
                        <div>
                            <label for="apartmentNumber" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                N° Apartamento
                                <span class="text-red-600">*</span>
                            </label>

                            <input
                                type="text"
                                wire:model='apartmentNumber'
                                class="block w-full px-4 py-3.5 border border-gray-200 rounded-xl bg-gray-50/50 text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 focus:bg-white transition-all text-sm"
                                id="apartmentNumber"
                                placeholder="Eje: 305"
                            >

                            @error('apartmentNumber')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- CATEGORÍA Y TIPO --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="category" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Categoría
                                <span class="text-red-600">*</span>
                            </label>

                            <select
                                wire:model.live="category"
                                id="category"
                                class="block w-full px-4 py-3.5 border border-gray-200 rounded-xl bg-gray-50/50 text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 focus:bg-white transition-all text-sm"
                            >
                                <option value="">Selecciona una categoría</option>

                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                                @endforeach
                            </select>

                            @error('category')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="issue_type" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Tipo de problema
                                <span class="text-red-600">*</span>
                            </label>

                            <select
                                wire:model="issue_type"
                                id="issue_type"
                                {{ empty($category) ? 'disabled' : '' }}
                                class="block w-full px-4 py-3.5 border border-gray-200 rounded-xl bg-gray-50/50 text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 focus:bg-white transition-all text-sm disabled:opacity-50 disabled:bg-gray-100"
                            >
                                <option value="">Selecciona el problema</option>

                                @foreach ($issue_types as $type)
                                    <option value="{{ $type }}">{{ $type }}</option>
                                @endforeach
                            </select>

                            @error('issue_type')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- DESCRIPCIÓN --}}
                    <div>
                        <label for="description" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                            Descripción adicional
                        </label>

                        <textarea
                            wire:model="description"
                            id="description"
                            rows="4"
                            class="block w-full px-4 py-3.5 border border-gray-200 rounded-xl bg-gray-50/50 text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 focus:bg-white transition-all text-sm"
                            placeholder="Describe el problema con más detalle..."
                        ></textarea>

                        @error('description')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- TRATAMIENTO DE DATOS --}}
                    <div class="flex items-start bg-slate-50 p-4 rounded-xl border border-gray-100">
                        <div class="flex items-center h-5">
                            <input
                                id="terms"
                                type="checkbox"
                                required
                                class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 cursor-pointer"
                            >
                        </div>

                        <div class="ml-3 text-xs leading-5">
                            <label for="terms" class="font-medium text-gray-500 cursor-pointer select-none">
                                Autorizo el tratamiento de mis datos personales de acuerdo con la
                                <a href="#" class="text-blue-600 hover:underline font-semibold">
                                    política de privacidad
                                </a>.
                            </label>
                        </div>
                    </div>

                    {{-- BOTÓN --}}
                    <div>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="w-full flex justify-center items-center space-x-3 py-4 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-[#002855] hover:bg-[#001f42] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-600 transition-all active:scale-[0.99] cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                        >
                            <svg
                                wire:loading.remove
                                wire:target="submit"
                                class="h-5 w-5 fill-current text-white"
                                viewBox="0 0 24 24"
                            >
                                <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.246 8.477 3.514 2.266 2.268 3.507 5.28 3.505 8.484-.004 6.657-5.34 11.997-11.953 11.997-2.005-.001-3.973-.502-5.713-1.455L0 24zm6.59-4.846c1.66.986 3.296 1.489 4.973 1.491 5.482 0 9.938-4.46 9.94-9.94.001-2.65-1.02-5.141-2.871-6.995C16.832 1.859 14.34 .839 11.7 1.839c-5.485 0-9.94 4.46-9.942 9.941-.001 1.814.501 3.493 1.493 5.148l-.994 3.633 3.73-.978zm11.567-5.32c-.29-.145-1.71-.846-1.976-.941-.266-.096-.46-.145-.652.146-.192.29-.741.941-.908 1.134-.167.192-.334.217-.624.073-.29-.145-1.223-.45-2.33-1.439-.86-.767-1.44-1.716-1.608-2.008-.168-.291-.018-.447.127-.591.13-.13.29-.34.436-.509.145-.17.193-.291.29-.485.097-.193.048-.364-.025-.509-.072-.145-.652-1.573-.893-2.152-.234-.564-.472-.488-.652-.497-.168-.008-.363-.01-.559-.01-.195 0-.513.073-.781.364-.268.292-1.023 1.001-1.023 2.441 0 1.44 1.047 2.839 1.192 3.033.145.193 2.062 3.149 4.994 4.415.698.301 1.244.48 1.67.615.702.224 1.342.193 1.848.118.563-.083 1.71-.699 1.951-1.374.24-.674.24-1.253.168-1.374-.072-.121-.266-.193-.556-.338z"/>
                            </svg>

                            <svg
                                wire:loading
                                wire:target="submit"
                                class="animate-spin h-5 w-5 text-white"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>

                            <span wire:loading.remove wire:target="submit">
                                Enviar y continuar por WhatsApp
                            </span>

                            <span wire:loading wire:target="submit">
                                Procesando...
                            </span>
                        </button>
                    </div>

                @endif

            </form>
        </div>
    </div>
</div>