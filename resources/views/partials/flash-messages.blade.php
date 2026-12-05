{{-- Mensajes de resultado de una acción (session success/error) y errores de validación. --}}
@foreach (['success' => 'alert-success fa-check-circle', 'error' => 'alert-danger fa-exclamation-triangle', 'info' => 'alert-info fa-info-circle'] as $key => $style)
    @if (session($key))
        @php [$alertClass, $iconClass] = explode(' ', $style); @endphp
        <div class="alert {{ $alertClass }} alert-dismissible fade show" role="alert">
            <i class="fas {{ $iconClass }} mr-1"></i> {{ session($key) }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif
@endforeach

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle mr-1"></i> Revisa los datos:
        <ul class="mb-0 mt-1 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif
