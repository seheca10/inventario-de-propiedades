{{--
    Galería de adjuntos del PQRS. Variables: $fotos (colección de TicketAttachment),
    opcional $max (cuántas miniaturas mostrar; el resto se indica como "+N").
    Funciona en modo claro y oscuro (no fija colores de texto).
--}}
@php
    $max = $max ?? null;
    $visibles = $max ? $fotos->take($max) : $fotos;
    $resto = $max ? max(0, $fotos->count() - $max) : 0;
@endphp

@once
    <style>
        .fotos-galeria { display: grid; grid-template-columns: repeat(auto-fill, minmax(84px, 1fr)); gap: 8px; }
        .fotos-galeria a { position: relative; display: block; aspect-ratio: 1; border-radius: 10px; overflow: hidden; background: rgba(127, 127, 127, .15); }
        .fotos-galeria img { width: 100%; height: 100%; object-fit: cover; transition: transform .2s; }
        .fotos-galeria a:hover img { transform: scale(1.05); }
        .fotos-galeria .video { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; font-size: .7rem; opacity: .8; }
        .fotos-galeria .mas { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0, 0, 0, .55); color: #fff; font-weight: 700; font-size: 1.1rem; }
        .fotos-preview { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
        .fotos-preview img { width: 64px; height: 64px; object-fit: cover; border-radius: 8px; }
        .fotos-cargando { font-size: .8rem; opacity: .75; }
    </style>
@endonce

<div class="fotos-galeria">
    @foreach ($visibles as $foto)
        <a href="{{ $foto->url }}" target="_blank" rel="noopener" title="{{ $foto->etapa }} · {{ $foto->uploaded_by }} · {{ $foto->created_at?->format('d/m/Y H:i') }}">
            @if ($foto->es_imagen)
                <img src="{{ $foto->url }}" alt="{{ $foto->etapa }}" loading="lazy">
            @else
                <span class="video"><i class="fas fa-film fa-2x mb-1"></i>Video</span>
            @endif
            @if ($loop->last && $resto > 0)
                <span class="mas">+{{ $resto }}</span>
            @endif
        </a>
    @endforeach
</div>
