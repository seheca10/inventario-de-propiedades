{{--
    Cuerpo del documento de inventario: secciones inspeccionadas y observaciones.
    Compartido por la vista HTML (view-document) y el PDF (download-file).
    Variables: $inventario, $paraPdf (bool).
--}}
@if ($inventario->propiedad)
    @include('partials.view-pdf.entrada_principal')
    @include('partials.view-pdf.sala_comedor_hall')
    @include('partials.view-pdf.alcoba_principal')
    @include('partials.view-pdf.bano_principal')
    @include('partials.view-pdf.cocina')
    @include('partials.view-pdf.habitaciones')
    @include('partials.view-pdf.banos_adicionales')
@else
    <p class="text-center text-muted">La inspección de este inventario aún no se ha diligenciado.</p>
@endif

@include('partials.view-pdf.secciones_extra')
@include('partials.view-pdf.observaciones')
