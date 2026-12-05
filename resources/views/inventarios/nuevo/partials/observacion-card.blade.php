{{-- Tarjeta de una observación del formulario. $obs incluye 'indice' (posición en $observaciones). --}}
<div class="ui-obs-card" wire:key="obs-{{ $obs['indice'] }}">
    @if(!empty($obs['imagen']))
        <div class="ui-obs-thumb">
            <img src="{{ asset('storage/' . $obs['imagen']) }}" alt="Evidencia">
        </div>
    @endif
    <div class="ui-obs-body">
        <p class="ui-obs-text">{{ $obs['texto'] }}</p>
        @if(!empty($obs['registrada']))
            <span class="ui-obs-date"><i class="far fa-clock"></i> {{ $obs['registrada'] }}</span>
        @endif
    </div>
    <button type="button" class="ui-obs-delete-btn" wire:click="eliminarObservacion({{ $obs['indice'] }})" title="Eliminar observación">
        <i class="fas fa-trash-alt"></i>
    </button>
</div>
