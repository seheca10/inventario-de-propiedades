<div>
    @if ($open && $inventario)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background: rgba(0,0,0,.4);">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-link mr-2"></i> Vincular el inventario #{{ $inventario->id }} a un inmueble
                        </h5>
                        <button type="button" class="close" wire:click="close" aria-label="Cerrar">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">
                            <strong>Inventario de {{ mb_strtolower($inventario->inventory_type_label) }}</strong>
                            · {{ $inventario->nombre_condominio }} · {{ $inventario->unit_label ?: 'sin unidad' }}
                            · {{ $inventario->arrendatario }}
                            @if ($inventario->numero_inmueble)
                                <span class="text-muted">· N° de inmueble {{ $inventario->numero_inmueble }}</span>
                            @endif
                        </p>

                        @if ($inventario->apartment)
                            <div class="alert alert-success d-flex justify-content-between align-items-center">
                                <span>
                                    <i class="fas fa-check-circle mr-1"></i>
                                    Vinculado a <strong>{{ $inventario->apartment->address_label }}</strong>.
                                    Puedes elegir otro inmueble abajo para corregirlo.
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="unlink"
                                        wire:confirm="¿Desvincular este inventario de su inmueble?">
                                    Desvincular
                                </button>
                            </div>
                        @elseif ($sugerido)
                            <div class="alert alert-info d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-lightbulb mr-1"></i> Coincide con <strong>{{ $sugerido->address_label }}</strong>.</span>
                                <button type="button" class="btn btn-sm btn-primary" wire:click="link({{ $sugerido->id }})">Vincular</button>
                            </div>
                        @endif

                        <div class="form-row">
                            <div class="form-group col-md-7">
                                <label for="link-condominio" class="font-weight-bold">Condominio</label>
                                <select id="link-condominio" class="form-control" wire:model.live="condominioId">
                                    <option value="">Selecciona el condominio</option>
                                    @foreach ($condominios as $condominio)
                                        <option value="{{ $condominio->id }}">{{ $condominio->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-5">
                                <label for="link-search" class="font-weight-bold">Agrupación o unidad</label>
                                <input id="link-search" type="text" class="form-control" wire:model.live.debounce.300ms="search" placeholder="Ej. 401">
                            </div>
                        </div>

                        @if (! $condominioId)
                            <p class="text-muted small mb-0">Elige el condominio para ver sus inmuebles.</p>
                        @elseif ($apartamentos->isEmpty())
                            <p class="text-muted small mb-0">
                                No hay inmuebles registrados que coincidan. Regístralo primero desde Propietarios
                                (al crearlo, el sistema te sugerirá este inventario).
                            </p>
                        @else
                            <ul class="list-group">
                                @foreach ($apartamentos as $apartamento)
                                    <li class="list-group-item d-flex justify-content-between align-items-center" wire:key="apto-{{ $apartamento->id }}">
                                        <span>
                                            <strong>{{ $apartamento->unit_label }}</strong>
                                            <small class="text-muted">· Propietario: {{ $apartamento->owner?->name ?? '—' }}</small>
                                        </span>
                                        @if ($inventario->apartment_id === $apartamento->id)
                                            <span class="badge badge-success">Vinculado</span>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-primary" wire:click="link({{ $apartamento->id }})">Vincular</button>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="close">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
